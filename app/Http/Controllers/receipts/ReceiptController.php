<?php

namespace App\Http\Controllers\receipts;

use App\Http\Controllers\Controller;
use App\Models\Receipt;
use App\Models\StudentStatement;
use App\Models\User;
use App\Services\receipts\ReceiptService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Receipts: the register, one receipt (print view and PDF), printing a past
 * payment's receipt, and cancelling. Every query is pinned to the user's school.
 */
class ReceiptController extends Controller
{
  public function __construct(private ReceiptService $receipts)
  {
  }

  public function index(Request $request)
  {
    $schoolId = (int) Auth::user()->school_id;
    $from = $request->date('from') ?? now()->subDays(30)->startOfDay();
    $to = $request->date('to') ?? now()->endOfDay();
    $q = trim((string) $request->input('q'));

    $query = Receipt::with(['student:id,first_name,surname,other_names,student_code,class_id', 'student.class:id,name,level', 'receiver:id,name'])
      ->where('receipts.school_id', $schoolId)
      ->whereBetween('paid_on', [$from->toDateString(), $to->toDateString()]);

    if ($request->filled('method') && array_key_exists($request->input('method'), Receipt::METHODS)) {
      $query->where('method', $request->input('method'));
    }
    if (in_array($request->input('status'), ['issued', 'cancelled'], true)) {
      $query->where('status', $request->input('status'));
    }
    if ($request->filled('cashier')) {
      $query->where('received_by', (int) $request->input('cashier'));
    }
    if ($q !== '') {
      $like = '%' . addcslashes($q, '%_\\') . '%';
      $query->where(function ($w) use ($like, $schoolId) {
        $w->where('number', 'like', $like)
          ->orWhere('payer_name', 'like', $like)
          ->orWhere('external_ref', 'like', $like)
          ->orWhereIn('student_id', fn ($s) => $s->select('id')->from('students')->where('school_id', $schoolId)
            ->where(fn ($n) => $n->where('student_code', 'like', $like)->orWhereRaw("CONCAT_WS(' ', first_name, surname) LIKE ?", [$like])->orWhereRaw("CONCAT_WS(' ', surname, first_name) LIKE ?", [$like])));
      });
    }

    $totals = (clone $query)->selectRaw("SUM(status = 'issued') AS issued, SUM(status = 'cancelled') AS cancelled, SUM(CASE WHEN status = 'issued' THEN amount ELSE 0 END) AS total")->first();
    $byMethod = (clone $query)->where('status', 'issued')->selectRaw('method, COUNT(*) n, SUM(amount) total')->groupBy('method')->get();
    $rows = $query->orderByDesc('paid_on')->orderByDesc('sequence')->paginate(50)->withQueryString();

    $cashiers = User::whereIn('id', Receipt::where('school_id', $schoolId)->whereNotNull('received_by')->distinct()->pluck('received_by'))
      ->orderBy('name')->get(['id', 'name']);

    return view('content.receipts.index', [
      'rows' => $rows,
      'totals' => $totals,
      'byMethod' => $byMethod,
      'cashiers' => $cashiers,
      'from' => $from,
      'to' => $to,
      'methods' => Receipt::METHODS,
    ]);
  }

  public function show(Receipt $receipt)
  {
    $this->ownOrAbort($receipt);

    return view('content.receipts.show', $this->viewData($receipt) + [
      'autoPrint' => request()->boolean('print'),
      'canCancel' => Auth::user()->can('cancel receipts') && !$receipt->isCancelled(),
    ]);
  }

  public function pdf(Receipt $receipt)
  {
    $this->ownOrAbort($receipt);
    $data = $this->viewData($receipt, true);
    $this->receipts->markPrinted($receipt, Auth::user());

    return Pdf::loadView('content.receipts.pdf', $data)
      ->setPaper('a5', 'portrait')
      ->setOption('isFontSubsettingEnabled', true)
      ->download($receipt->number . '.pdf');
  }

  /**
   * Bare page that prints itself (loaded in a hidden frame by the Print buttons).
   * Each load counts as a print, so later prints are stamped COPY.
   */
  public function printView(Receipt $receipt)
  {
    $this->ownOrAbort($receipt);
    $data = $this->viewData($receipt);
    $this->receipts->markPrinted($receipt, Auth::user());

    return response()->view('content.receipts.print', $data + ['copies' => request()->integer('copies') === 2 ? 2 : 1])
      ->header('Cache-Control', 'no-store');
  }

  /** The receipt for a statement line; payments from before receipts get numbered now. */
  public function forStatement(StudentStatement $statement): RedirectResponse
  {
    abort_unless((int) $statement->school_id === (int) Auth::user()->school_id, 404);

    try {
      $receipt = $this->receipts->forStatement($statement, Auth::user());
    } catch (RuntimeException $e) {
      return back()->with('error', $e->getMessage());
    }

    return redirect()->route('receipts.show', $receipt);
  }

  public function cancel(Request $request, Receipt $receipt): RedirectResponse
  {
    $this->ownOrAbort($receipt);
    $data = $request->validate(
      ['reason' => 'required|string|min:5|max:255'],
      ['reason.required' => 'Say why the receipt is being cancelled.', 'reason.min' => 'Give a little more detail on why.']
    );

    try {
      $this->receipts->cancel($receipt, $data['reason'], Auth::user());
    } catch (RuntimeException $e) {
      return back()->with('error', $e->getMessage());
    }

    return redirect()->route('receipts.show', $receipt)
      ->with('success', "Receipt {$receipt->number} cancelled. The payment was reversed on the student's statement.");
  }

  private function ownOrAbort(Receipt $receipt): void
  {
    abort_unless((int) $receipt->school_id === (int) Auth::user()->school_id, 404);
  }

  private function viewData(Receipt $receipt, bool $forPdf = false): array
  {
    $receipt->load(['student.class', 'term', 'school', 'receiver:id,name', 'canceller:id,name']);
    $school = $receipt->school;

    $logo = null;
    if ($school?->logo && Storage::disk('public')->exists($school->logo)) {
      $logo = $forPdf
        ? 'data:image/png;base64,' . base64_encode(Storage::disk('public')->get($school->logo))
        : asset('storage/' . $school->logo);
    }

    $address = trim((string) $school?->address);

    return [
      'receipt' => $receipt,
      'school' => $school,
      'logo' => $logo,
      'address' => in_array(strtoupper($address), ['', 'N/A', 'NA'], true) ? null : $address,
      'words' => ReceiptService::amountInWords((float) $receipt->amount),
      'reprint' => (int) $receipt->print_count, // prints so far: 0 = this is the original
      'termLabel' => $receipt->term ? trim($receipt->term->type . ' ' . $receipt->term->academic_year) : null,
      'paidOn' => Carbon::parse($receipt->paid_on),
    ];
  }
}
