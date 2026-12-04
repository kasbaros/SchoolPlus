@extends('layouts/contentNavbarLayout')

@section('title', 'Notifications')

@php
  use Illuminate\Support\Str;
  use Illuminate\Support\Facades\Route;

  $user = auth()->user();
  $money = fn ($v) => 'UGX ' . number_format((float) $v);

  // Turns one stored notification into what the page shows: icon, tone, title, summary and details.
  $describe = function ($n) use ($user, $money) {
      $d = is_array($n->data) ? $n->data : [];
      $class = class_basename($n->type);
      $sameSchool = isset($d['school_id']) && (int) $d['school_id'] === (int) ($user->school_id ?? 0);
      $toneOf = fn ($t) => match ($t) { 'success' => 'ok', 'warning' => 'warn', 'danger', 'error' => 'bad', default => 'info' };

      $v = [
          'kind' => Str::headline(Str::replaceLast('Notification', '', $class)),
          'icon' => 'bx-bell', 'tone' => $toneOf($d['type'] ?? null),
          'title' => $d['title'] ?? $d['subject'] ?? Str::headline($class),
          'summary' => '', 'lines' => [], 'facts' => [], 'stats' => [], 'rows' => [], 'link' => null,
      ];
      $message = trim((string) ($d['message'] ?? ''));

      switch ($class) {
          case 'SchoolTermIssueNotification':
              $v['kind'] = 'Term setup';
              $v['icon'] = 'bx-calendar-exclamation';
              $subject = (string) ($d['subject'] ?? 'Term issue');
              if (preg_match('/^\[(.+?)\]\s*(.*)$/', $subject, $m)) {
                  $v['title'] = $m[2] ?: 'Term issue';
                  $v['facts']['School'] = $m[1];
              }
              // The message repeats "School: X" on its first line; the fact above already says it.
              $lines = array_values(array_filter(array_map('trim', explode("\n", $message)), fn ($l) => $l !== '' && !Str::startsWith($l, 'School:')));
              $v['lines'] = $lines;
              $v['summary'] = $lines[0] ?? '';
              if ($sameSchool && Route::has('terms.index') && $user->can('view terms')) {
                  $v['link'] = ['href' => route('terms.index'), 'label' => 'Open terms'];
              }
              break;

          case 'BulkPaymentProcessCompleted':
              $v['kind'] = 'Payment upload';
              $v['icon'] = 'bx-upload';
              $v['tone'] = match ($d['status'] ?? null) { 'success' => 'ok', 'partial' => 'warn', 'failed', 'error' => 'bad', default => $v['tone'] };
              $v['kind'] = 'Payments';
              $v['title'] = match ($v['tone']) { 'ok' => 'Payment upload finished', 'warn' => 'Payment upload finished with problems', 'bad' => 'Payment upload failed', default => $v['title'] };
              $v['summary'] = $message;
              $v['lines'] = $message !== '' ? [$message] : [];
              foreach ((array) ($d['failed_rows'] ?? []) as $r) {
                  $v['rows'][] = ['row' => $r['row'] ?? '–', 'code' => $r['student_code'] ?? '–', 'error' => $r['error'] ?? 'Failed'];
              }
              if (Route::has('fees.all-past-payments')) {
                  $v['link'] = ['href' => route('fees.all-past-payments'), 'label' => 'See payments'];
              }
              break;

          case 'YearClosureNotification':
              $year = (string) ($d['year'] ?? '');
              $s = (array) ($d['summary'] ?? []);
              $v['kind'] = 'Year closure';
              $v['icon'] = 'bx-archive';
              $v['tone'] = 'info';
              $v['title'] = 'Academic year ' . $year . ' closed';
              $v['summary'] = isset($s['collection_rate'])
                  ? number_format((float) $s['collection_rate'], 1) . '% of fees collected · ' . number_format((int) ($s['total_students'] ?? 0)) . ' students'
                  : $message;
              if ($s) {
                  $v['stats'] = array_filter([
                      'Students' => isset($s['total_students']) ? number_format((int) $s['total_students']) : null,
                      'Collected' => isset($s['collection_rate']) ? number_format((float) $s['collection_rate'], 1) . '%' : null,
                      'Promoted' => isset($s['students_promoted']) ? number_format((int) $s['students_promoted']) : null,
                      'Repeating' => isset($s['students_retained']) ? number_format((int) $s['students_retained']) : null,
                      'Graduated' => isset($s['students_graduated']) ? number_format((int) $s['students_graduated']) : null,
                  ], fn ($x) => $x !== null);
                  $v['facts'] = array_filter([
                      'Fees expected' => isset($s['total_fees_expected']) ? $money($s['total_fees_expected']) : null,
                      'Fees paid' => isset($s['total_fees_paid']) ? $money($s['total_fees_paid']) : null,
                      'Still owed' => isset($s['outstanding_balance']) ? $money($s['outstanding_balance']) : null,
                      'Overpaid' => !empty((float) ($s['excess_amount'] ?? 0)) ? $money($s['excess_amount']) : null,
                      'Closed on' => !empty($s['closure_date']) ? \Carbon\Carbon::parse($s['closure_date'])->format('j M Y, g:i a') : null,
                  ], fn ($x) => $x !== null);
              }
              if ($sameSchool && $year !== '' && Route::has('academic-years.show')) {
                  $v['link'] = ['href' => route('academic-years.show', $year), 'label' => 'Open year ' . $year];
              }
              break;

          case 'TermFeesFixCompleted':
              $v['kind'] = !empty($d['is_dry_run']) ? 'Balance check (preview)' : 'Balance fix';
              $v['icon'] = 'bx-wrench';
              $v['summary'] = $message;
              $v['lines'] = $message !== '' ? [$message] : [];
              $st = (array) ($d['stats'] ?? []);
              $v['stats'] = array_filter([
                  'Checked' => $st['total_processed'] ?? null, 'Fixed' => $st['fixed'] ?? null,
                  'Skipped' => $st['skipped'] ?? null, 'Errors' => $st['errors'] ?? null,
              ], fn ($x) => $x !== null);
              $v['stats'] = array_map(fn ($x) => number_format((int) $x), $v['stats']);
              break;

          case 'FeesAuditCompleted':
              $v['kind'] = 'Fees audit';
              $v['icon'] = 'bx-search-alt';
              $v['summary'] = $message;
              $v['lines'] = $message !== '' ? [$message] : [];
              $v['stats'] = array_map(fn ($x) => number_format((int) $x), array_filter([
                  'Issues found' => $d['total_issues'] ?? null,
                  'Fixed automatically' => is_numeric($d['auto_fixed'] ?? null) ? $d['auto_fixed'] : null,
              ], fn ($x) => $x !== null));
              break;

          case 'StudentCodeMigrationNotification':
              $v['kind'] = 'Student code';
              $v['icon'] = 'bx-id-card';
              $v['summary'] = trim(($d['student_name'] ?? 'A student') . ' now uses ' . ($d['new_code'] ?? 'a new code'));
              $v['facts'] = array_filter([
                  'Student' => $d['student_name'] ?? null, 'Old code' => $d['old_code'] ?? null,
                  'New code' => $d['new_code'] ?? null, 'School' => $d['school_name'] ?? null,
              ]);
              break;

          case 'StudentPromotionAlert':
              $names = array_values((array) ($d['students'] ?? []));
              $v['kind'] = 'Promotion';
              $v['icon'] = 'bx-trending-up';
              $v['title'] = count($names) . ' ' . Str::plural('student', count($names)) . ' to review for promotion';
              $v['summary'] = implode(', ', array_slice($names, 0, 3)) . (count($names) > 3 ? ' and ' . (count($names) - 3) . ' more' : '');
              $v['lines'] = $names ? [implode(', ', $names)] : [];
              break;

          default:
              $v['summary'] = $message;
              $v['lines'] = $message !== '' ? array_values(array_filter(array_map('trim', explode("\n", $message)))) : [];
      }

      $v['summary'] = Str::limit(preg_replace('/\s+/', ' ', (string) $v['summary']), 140);
      return $v;
  };

  $dayLabel = function ($date) {
      if ($date->isToday()) return 'Today';
      if ($date->isYesterday()) return 'Yesterday';
      return $date->year === now()->year ? $date->format('l, j F') : $date->format('j F Y');
  };
  $groups = $notifications->getCollection()->groupBy(fn ($n) => $n->created_at->toDateString());

  $scope = array_filter(['period' => $period]);
  $filtered = $period !== null || $status === 'unread';
@endphp

@section('page-style')
<style>
  .nt-page { max-width: 880px; }
  .nt-bar { display: flex; flex-wrap: wrap; gap: .75rem; align-items: center; justify-content: space-between; margin-bottom: 1.25rem; }
  .nt-bar form { display: flex; gap: .5rem; align-items: center; margin: 0; }
  .nt-bar select.sp-ctl { min-width: 160px; }

  .nt-day { margin: 1.5rem 0 .5rem; font-size: .75rem; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: var(--tk-ink-3); }
  .nt-day:first-of-type { margin-top: 0; }
  .nt-list { list-style: none; margin: 0; padding: 0; border: 1px solid var(--tk-border); border-radius: var(--tk-radius); background: var(--tk-raised); overflow: hidden; }
  .nt-item + .nt-item { border-top: 1px solid var(--tk-border); }

  .nt-toggle { all: unset; box-sizing: border-box; width: 100%; display: grid; grid-template-columns: 40px 1fr auto; gap: .875rem; align-items: start; padding: .95rem 1rem; cursor: pointer; transition: background-color 160ms ease; }
  .nt-toggle:hover { background: var(--tk-surface-2); }
  .nt-toggle:focus-visible { outline: 2px solid var(--tk-primary); outline-offset: -2px; }
  .nt-item.is-open .nt-toggle { background: var(--tk-surface-2); }

  .nt-ico { width: 40px; height: 40px; border-radius: 10px; display: grid; place-items: center; font-size: 1.25rem; background: var(--tk-primary-soft); color: var(--tk-primary-strong); }
  .nt-ico.ok { background: var(--tk-ok-soft); color: var(--tk-ok); }
  .nt-ico.warn { background: var(--tk-warn-soft); color: var(--tk-warn); }
  .nt-ico.bad { background: var(--tk-bad-soft); color: var(--tk-bad); }

  .nt-main { min-width: 0; }
  .nt-title { display: block; font-weight: 600; color: var(--tk-ink-2); line-height: 1.35; }
  .nt-item.is-unread .nt-title { font-weight: 700; color: var(--tk-ink); }
  .nt-sum { display: block; margin-top: .15rem; color: var(--tk-ink-2); font-size: .875rem; line-height: 1.45; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .nt-item.is-open .nt-sum { display: none; }
  .nt-meta { display: block; margin-top: .3rem; font-size: .75rem; color: var(--tk-ink-3); }

  .nt-end { display: flex; align-items: center; gap: .6rem; padding-top: .55rem; }
  .nt-dot { width: 9px; height: 9px; border-radius: 50%; background: var(--tk-primary); }
  .nt-item:not(.is-unread) .nt-dot { visibility: hidden; }
  .nt-chev { font-size: 1.25rem; color: var(--tk-ink-3); transition: transform 200ms var(--tk-ease); }
  .nt-item.is-open .nt-chev { transform: rotate(180deg); }

  .nt-panel { padding: 0 1rem 1.1rem calc(1rem + 40px + .875rem); background: var(--tk-surface-2); }
  .nt-panel p { margin: 0 0 .5rem; color: var(--tk-ink); line-height: 1.55; }
  .nt-panel .sp-stats { margin: .75rem 0; }
  .nt-panel .sp-facts { margin: .75rem 0 0; }
  .nt-table { width: 100%; margin-top: .75rem; border-collapse: collapse; font-size: .8125rem; background: var(--tk-raised); border: 1px solid var(--tk-border); border-radius: 8px; overflow: hidden; }
  .nt-table th, .nt-table td { padding: .45rem .65rem; text-align: left; border-bottom: 1px solid var(--tk-border); color: var(--tk-ink); }
  .nt-table th { font-weight: 600; color: var(--tk-ink-2); background: var(--tk-surface-2); }
  .nt-table tr:last-child td { border-bottom: 0; }
  .nt-good { display: flex; gap: .4rem; align-items: center; margin-top: .5rem; color: var(--tk-ok); font-weight: 600; font-size: .875rem; }
  .nt-actions { display: flex; flex-wrap: wrap; gap: .5rem; margin-top: 1rem; }

  .nt-page .sp-pager { margin-top: 1rem; }

  @media (max-width: 575.98px) {
    .nt-toggle { grid-template-columns: 34px 1fr auto; gap: .7rem; padding: .85rem .8rem; }
    .nt-ico { width: 34px; height: 34px; font-size: 1.1rem; }
    .nt-panel { padding: 0 .8rem 1rem; }
    .nt-bar, .nt-bar form { width: 100%; }
    .nt-bar select.sp-ctl { flex: 1 1 auto; }
  }
  @media (prefers-reduced-motion: reduce) {
    .nt-chev, .nt-toggle { transition: none; }
  }
</style>
@endsection

@section('content')
<div class="sp-page nt-page">
  <x-sp.page-header eyebrow="Inbox" title="Notifications">
    <p class="sp-lede" data-nt-lede>
      @if ($unreadTotal)
        {{ $unreadTotal }} unread. Select a notification to read it.
      @else
        You're all caught up.
      @endif
    </p>
    <x-slot:actions>
      <form method="POST" action="{{ route('notifications.markAllAsRead') }}" data-nt-markall @if (!$unreadTotal) hidden @endif>
        @csrf
        <button type="submit" class="sp-button sp-quiet"><i class="bx bx-check-double" aria-hidden="true"></i> Mark all as read</button>
      </form>
    </x-slot:actions>
  </x-sp.page-header>

  <div class="nt-bar">
    <nav class="sp-seg" aria-label="Show">
      <a href="{{ route('notifications.index', $scope) }}" @if ($status === 'all') aria-current="page" @endif>All <span class="n">{{ number_format($allCount) }}</span></a>
      <a href="{{ route('notifications.index', $scope + ['status' => 'unread']) }}" @if ($status === 'unread') aria-current="page" @endif>Unread <span class="n" data-nt-unread-scope>{{ number_format($unreadInScope) }}</span></a>
    </nav>
    <form method="GET" action="{{ route('notifications.index') }}">
      @if ($status === 'unread')<input type="hidden" name="status" value="unread">@endif
      <label for="nt-period" class="visually-hidden">When</label>
      <select id="nt-period" name="period" class="sp-ctl" data-nt-autosubmit>
        <option value="">Any time</option>
        @foreach ($periods as $key => $label)
          <option value="{{ $key }}" @selected($period === $key)>{{ $label }}</option>
        @endforeach
      </select>
      <noscript><button type="submit" class="sp-button sp-quiet">Apply</button></noscript>
    </form>
  </div>

  @if ($notifications->isEmpty())
    @if ($filtered)
      <x-sp.empty icon="bx-filter-alt" title="Nothing here" text="{{ $status === 'unread' ? 'No unread notifications' : 'No notifications' }}{{ $period ? ' for ' . Str::lower($periods[$period]) : '' }}.">
        <a href="{{ route('notifications.index') }}" class="sp-button sp-quiet">Show all notifications</a>
      </x-sp.empty>
    @else
      <x-sp.empty icon="bx-bell" title="No notifications yet" text="Results of payment uploads, year closures and term problems will appear here." />
    @endif
  @else
    @foreach ($groups as $date => $items)
      <h2 class="nt-day">{{ $dayLabel($items->first()->created_at) }}</h2>
      <ul class="nt-list">
        @foreach ($items as $n)
          @php $v = $describe($n); $pid = 'nt-p-' . $n->id; @endphp
          <li class="nt-item {{ $n->read_at ? '' : 'is-unread' }}" data-nt-item
              data-id="{{ $n->id }}"
              data-read-url="{{ route('notifications.read', $n->id) }}"
              data-unread-url="{{ route('notifications.unread', $n->id) }}">
            <button type="button" class="nt-toggle" aria-expanded="false" aria-controls="{{ $pid }}">
              <span class="nt-ico {{ $v['tone'] }}" aria-hidden="true"><i class="bx {{ $v['icon'] }}"></i></span>
              <span class="nt-main">
                <span class="nt-title">{{ $v['title'] }}</span>
                @if ($v['summary'] !== '')<span class="nt-sum">{{ $v['summary'] }}</span>@endif
                <span class="nt-meta">
                  {{ $v['kind'] }} · <time datetime="{{ $n->created_at->toIso8601String() }}" title="{{ $n->created_at->format('j M Y, g:i a') }}">{{ $n->created_at->diffForHumans() }}</time>
                  <span class="visually-hidden" data-nt-state>{{ $n->read_at ? '' : ', unread' }}</span>
                </span>
              </span>
              <span class="nt-end" aria-hidden="true">
                <span class="nt-dot"></span>
                <i class="bx bx-chevron-down nt-chev"></i>
              </span>
            </button>

            <div class="nt-panel" id="{{ $pid }}" hidden>
              @foreach ($v['lines'] as $line)
                <p>{{ $line }}</p>
              @endforeach

              @if ($v['stats'])
                <div class="sp-stats">
                  @foreach ($v['stats'] as $label => $value)
                    <x-sp.stat :value="$value" :label="$label" />
                  @endforeach
                </div>
              @endif

              @if ($v['facts'])
                <dl class="sp-facts">
                  @foreach ($v['facts'] as $label => $value)
                    <dt>{{ $label }}</dt><dd>{{ $value }}</dd>
                  @endforeach
                </dl>
              @endif

              @if ($v['rows'])
                <table class="nt-table">
                  <caption class="visually-hidden">Rows that failed</caption>
                  <thead><tr><th scope="col">Row</th><th scope="col">Student code</th><th scope="col">Problem</th></tr></thead>
                  <tbody>
                    @foreach ($v['rows'] as $r)
                      <tr><td>{{ $r['row'] }}</td><td>{{ $r['code'] }}</td><td>{{ $r['error'] }}</td></tr>
                    @endforeach
                  </tbody>
                </table>
              @elseif (class_basename($n->type) === 'BulkPaymentProcessCompleted' && $v['tone'] === 'ok')
                <p class="nt-good"><i class="bx bx-check-circle" aria-hidden="true"></i> Every row was recorded.</p>
              @endif

              <div class="nt-actions">
                @if ($v['link'])
                  <a href="{{ $v['link']['href'] }}" class="sp-button sp-go sp-sm">{{ $v['link']['label'] }} <i class="bx bx-right-arrow-alt" aria-hidden="true"></i></a>
                @endif
                <button type="button" class="sp-button sp-plain sp-sm" data-nt-flip>{{ $n->read_at ? 'Mark as unread' : 'Mark as read' }}</button>
              </div>
            </div>
          </li>
        @endforeach
      </ul>
    @endforeach

    @if ($notifications->hasPages())
      <x-sp.pager :paginator="$notifications" />
    @endif
  @endif
</div>
@endsection

@section('page-script')
<script>
(function () {
  const page = document.querySelector('.nt-page');
  if (!page) return;
  const token = document.querySelector('meta[name="csrf-token"]')?.content || '';
  const lede = page.querySelector('[data-nt-lede]');
  const markAll = page.querySelector('[data-nt-markall]');
  const scopeCount = page.querySelector('[data-nt-unread-scope]');

  page.querySelector('[data-nt-autosubmit]')?.addEventListener('change', (e) => e.target.form.submit());

  function showUnread(total) {
    if (lede) lede.textContent = total ? `${total} unread. Select a notification to read it.` : "You're all caught up.";
    if (markAll) markAll.hidden = !total;
    const dot = document.querySelector('.notification-status-dot');
    if (dot) dot.style.display = total ? '' : 'none';
    const title = document.querySelector('.notification-title');
    if (title && /\d+/.test(title.textContent)) title.textContent = title.textContent.replace(/\d+/, total);
  }

  function setRead(item, read) {
    item.classList.toggle('is-unread', !read);
    const state = item.querySelector('[data-nt-state]');
    if (state) state.textContent = read ? '' : ', unread';
    const flip = item.querySelector('[data-nt-flip]');
    if (flip) flip.textContent = read ? 'Mark as unread' : 'Mark as read';
    if (scopeCount) {
      const n = Math.max(0, (parseInt(scopeCount.textContent.replace(/\D/g, ''), 10) || 0) + (read ? -1 : 1));
      scopeCount.textContent = n.toLocaleString();
    }
  }

  async function save(item, read) {
    const wasUnread = item.classList.contains('is-unread');
    if (wasUnread !== read) return; // already in that state
    setRead(item, read);
    try {
      const res = await fetch(read ? item.dataset.readUrl : item.dataset.unreadUrl, {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin',
        
      });
      if (!res.ok) throw new Error(res.status);
      const data = await res.json();
      showUnread(data.unread);
    } catch (err) {
      setRead(item, !read);
      window.spNotify?.toast?.('error', 'Could not update that notification. Please try again.');
    }
  }

  function toggle(item, open) {
    const btn = item.querySelector('.nt-toggle');
    const panel = item.querySelector('.nt-panel');
    btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    panel.hidden = !open;
    item.classList.toggle('is-open', open);
    if (open) save(item, true);
  }

  page.querySelectorAll('[data-nt-item]').forEach((item) => {
    item.querySelector('.nt-toggle').addEventListener('click', () => toggle(item, !item.classList.contains('is-open')));
    item.querySelector('[data-nt-flip]')?.addEventListener('click', () => save(item, item.classList.contains('is-unread')));
  });

  const openId = @json($openId);
  if (openId) {
    const target = page.querySelector(`[data-nt-item][data-id="${CSS.escape(openId)}"]`);
    if (target) {
      toggle(target, true);
      target.scrollIntoView({ block: 'center' });
      target.querySelector('.nt-toggle').focus({ preventScroll: true });
    }
  }
})();
</script>

<script>
  if (typeof Echo !== 'undefined' && {{ auth()->check() ? 'true' : 'false' }}) {
    Echo.private('App.Models.User.{{ auth()->id() }}')
      .notification((notification) => {
        const notificationDot = document.querySelector('.notification-status-dot');
        if (notificationDot) { notificationDot.style.display = 'block'; }
        const notificationCount = document.querySelector('.notification-title');
        if (notificationCount) {
          const count = parseInt(notificationCount.textContent.match(/\d+/)[0]) + 1;
          notificationCount.textContent = `Notifications (${count})`;
        }
      });
  }
</script>
@endsection
