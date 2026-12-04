<?php

namespace App\Http\Controllers\accounting;

use App\Http\Controllers\Controller;
use App\Models\Term;
use App\Services\accounting\CashReceiptsBookService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CashReceiptsController extends Controller
{
  public function __construct(protected CashReceiptsBookService $book)
  {
  }

  public function index(Request $request)
  {
    $schoolId = (int) auth()->user()->school_id;
    [$filters, $term, $terms] = $this->filters($request, $schoolId);

    $summary = $this->book->summary($schoolId, $filters);
    $ledger = $this->book->page($schoolId, $filters, (int) $request->input('page', 1));

    $classes = DB::table('classes')
      ->where('school_id', $schoolId)->whereNull('deleted_at')
      ->orderBy('level')->orderBy('name')
      ->get(['id', 'name', 'level'])
      ->map(function ($c) {
        $c->label = $this->book->classLabel($c->level, $c->name);
        return $c;
      });

    return view('content.accounting.cash-receipts', [
      'filters' => $filters,
      'term' => $term,
      'terms' => $terms,
      'classes' => $classes,
      'summary' => $summary,
      'ledger' => $ledger,
      'channels' => CashReceiptsBookService::CHANNELS,
    ]);
  }

  public function export(Request $request): StreamedResponse
  {
    $schoolId = (int) auth()->user()->school_id;
    [$filters] = $this->filters($request, $schoolId);
    $book = $this->book;
    $name = 'cash-receipts-' . $filters['from'] . '-to-' . $filters['to'] . '.csv';

    return response()->streamDownload(function () use ($book, $schoolId, $filters) {
      $out = fopen('php://output', 'w');
      fputcsv($out, ['Date', 'Reference', 'Student', 'Student code', 'Class', 'Channel', 'Narration', 'Amount', 'Running total']);
      $running = 0;
      foreach ($book->cursor($schoolId, $filters) as $r) {
        $running += (float) $r->amount;
        fputcsv($out, [
          substr($r->transaction_date, 0, 10),
          $r->reference,
          $r->student_name,
          $r->student_code ?: $r->legacy_code,
          $book->classLabel($r->class_level, $r->class_name),
          CashReceiptsBookService::CHANNELS[$r->channel] ?? $r->channel,
          $r->narration,
          number_format((float) $r->amount, 2, '.', ''),
          number_format($running, 2, '.', ''),
        ]);
      }
      fclose($out);
    }, $name, ['Content-Type' => 'text/csv']);
  }

  /** @return array{0: array, 1: ?Term, 2: \Illuminate\Support\Collection} */
  protected function filters(Request $request, int $schoolId): array
  {
    $terms = Term::where('school_id', $schoolId)->orderByDesc('start_date')->get();

    $term = $request->filled('term_id')
      ? $terms->firstWhere('id', (int) $request->input('term_id'))
      : null;

    $usingDates = $request->filled('from') || $request->filled('to');
    if (!$term && !$usingDates) {
      $term = $terms->firstWhere('is_current', 1) ?? $terms->first();
    }

    $parse = function ($v) {
      try {
        return $v ? Carbon::parse($v)->toDateString() : null;
      } catch (\Throwable) {
        return null;
      }
    };

    $from = $parse($request->input('from'));
    $to = $parse($request->input('to'));

    if (!$usingDates && $term) {
      $from = Carbon::parse($term->start_date)->toDateString();
      $to = Carbon::parse($term->end_date)->toDateString();
    }

    $from ??= now()->startOfMonth()->toDateString();
    $to ??= now()->toDateString();
    if ($from > $to) {
      [$from, $to] = [$to, $from];
    }

    $channel = $request->input('channel');
    if (!is_string($channel) || !isset(CashReceiptsBookService::CHANNELS[$channel])) {
      $channel = null;
    }

    return [[
      'from' => $from,
      'to' => $to,
      'term_id' => $usingDates ? null : $term?->id,
      'channel' => $channel,
      'class_id' => $request->filled('class_id') ? (int) $request->input('class_id') : null,
      'search' => $request->filled('search') ? mb_substr(trim($request->input('search')), 0, 80) : null,
      'include_non_cash' => $request->boolean('include_non_cash'),
    ], $usingDates ? null : $term, $terms];
  }
}
