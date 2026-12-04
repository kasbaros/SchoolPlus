<?php

namespace App\Http\Controllers\others;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
  /** Periods the list can be narrowed to, with their labels. */
  public const PERIODS = [
    'week' => 'This week',
    'last-week' => 'Last week',
    'month' => 'This month',
  ];

  public function index(Request $request): View
  {
    return $this->listing($request, $request->query('period'));
  }

  /** Old navbar links (/notifications/filter/week) land on the same list. */
  public function filter(Request $request, $period): View
  {
    return $this->listing($request, $period);
  }

  public function show(string $notification): RedirectResponse
  {
    $item = auth()->user()->notifications()->findOrFail($notification);
    $item->markAsRead();

    // Open the list on the page that holds this item, with the item expanded.
    $position = auth()->user()->notifications()->where('created_at', '>', $item->created_at)->count();
    $page = intdiv($position, 15) + 1;

    return redirect()->route('notifications.index', array_filter(['page' => $page > 1 ? $page : null, 'open' => $item->id]));
  }

  public function markRead(Request $request, string $notification): JsonResponse|RedirectResponse
  {
    $item = auth()->user()->notifications()->findOrFail($notification);
    $item->markAsRead();

    return $this->stateResponse($request);
  }

  public function markUnread(Request $request, string $notification): JsonResponse|RedirectResponse
  {
    $item = auth()->user()->notifications()->findOrFail($notification);
    $item->markAsUnread();

    return $this->stateResponse($request);
  }

  public function markAllAsRead(Request $request): JsonResponse|RedirectResponse
  {
    $count = auth()->user()->unreadNotifications()->count();
    auth()->user()->unreadNotifications()->update(['read_at' => now()]);

    if ($request->expectsJson()) {
      return response()->json(['unread' => 0]);
    }

    return back()->with('success', $count ? 'Marked ' . $count . ' ' . ($count === 1 ? 'notification' : 'notifications') . ' as read.' : 'Nothing unread.');
  }

  private function listing(Request $request, ?string $period): View
  {
    $user = auth()->user();
    $period = array_key_exists((string) $period, self::PERIODS) ? $period : null;
    $status = $request->query('status') === 'unread' ? 'unread' : 'all';

    $query = $user->notifications();
    if ($period) {
      [$start, $end] = $this->range($period);
      $query->whereBetween('created_at', [$start, $end]);
    }

    $allCount = (clone $query)->count();
    $unreadInScope = (clone $query)->whereNull('read_at')->count();

    if ($status === 'unread') {
      $query->whereNull('read_at');
    }

    $notifications = $query->paginate(15)->withQueryString();

    return view('content.notifications.index', [
      'notifications' => $notifications,
      'period' => $period,
      'status' => $status,
      'periods' => self::PERIODS,
      'allCount' => $allCount,
      'unreadInScope' => $unreadInScope,
      'unreadTotal' => $user->unreadNotifications()->count(),
      'openId' => $request->query('open'),
    ]);
  }

  private function range(string $period): array
  {
    $now = Carbon::now();

    return match ($period) {
      'week' => [$now->copy()->startOfWeek(), $now->copy()->endOfWeek()],
      'last-week' => [$now->copy()->subWeek()->startOfWeek(), $now->copy()->subWeek()->endOfWeek()],
      'month' => [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()],
    };
  }

  private function stateResponse(Request $request): JsonResponse|RedirectResponse
  {
    if ($request->expectsJson()) {
      return response()->json(['unread' => auth()->user()->unreadNotifications()->count()]);
    }

    return back();
  }
}
