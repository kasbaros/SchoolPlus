@extends('layouts/contentNavbarLayout')

@section('title', 'Subject changes - Subjects')

@section('content')
<style>
  .chg-filter { margin-bottom: 1rem; overflow-x: auto; scrollbar-width: none; }
  .chg-filter::-webkit-scrollbar { display: none; }
  .chg-list { display: grid; gap: .6rem; }
  .chg { background: var(--tk-surface); border: 1px solid var(--tk-border); border-radius: var(--tk-radius); padding: .9rem 1.1rem; display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: .5rem 1rem; align-items: start; }
  .chg-who { display: flex; align-items: baseline; flex-wrap: wrap; gap: .25rem .5rem; }
  .chg-who a, .chg-who strong { font-weight: 700; color: var(--tk-ink); text-decoration: none; }
  .chg-who a:hover { color: var(--tk-primary); }
  .chg-who small { font-size: .75rem; color: var(--tk-ink-3); }
  .chg-what { margin-top: .3rem; font-weight: 600; color: var(--tk-ink); display: flex; align-items: center; flex-wrap: wrap; gap: .4rem; }
  .chg-what .kind { font-size: .6875rem; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; color: var(--tk-ink-3); }
  .chg-reason { margin: .35rem 0 0; font-size: .8125rem; color: var(--tk-ink-2); }
  .chg-meta { margin-top: .45rem; display: flex; flex-wrap: wrap; gap: .25rem .9rem; font-size: .75rem; color: var(--tk-ink-3); }
  .chg-meta i { margin-right: .2rem; }
  .chg-note { margin-top: .5rem; padding: .45rem .65rem; border-radius: 8px; background: var(--tk-surface-2); font-size: .8125rem; color: var(--tk-ink-2); }
  .chg-side { display: flex; flex-direction: column; align-items: flex-end; gap: .5rem; }
  .chg-actions { display: flex; flex-wrap: wrap; gap: .35rem; justify-content: flex-end; }
  .chg-actions form { margin: 0; }
  .chg-form { grid-column: 1 / -1; display: none; gap: .5rem; align-items: center; padding-top: .7rem; border-top: 1px dashed var(--tk-border); }
  .chg-form.is-open { display: flex; }
  .chg-form .sp-ctl { flex: 1; min-width: 0; }
  .sp-page > .sp-note { margin-bottom: 1rem; }

  @media (max-width: 575.98px) {
    .chg { grid-template-columns: 1fr; }
    .chg-side { align-items: stretch; }
    .chg-side .sp-pill { align-self: flex-start; }
    .chg-actions > * { flex: 1; }
    .chg-actions .sp-button { width: 100%; justify-content: center; }
    .chg-form.is-open { flex-direction: column; align-items: stretch; }
  }
</style>

@php
  $tabs = [
    'pending' => ['Waiting', 'bx-time-five'],
    'approved' => ['Approved', 'bx-check-circle'],
    'rejected' => ['Rejected', 'bx-x-circle'],
    'cancelled' => ['Cancelled', 'bx-block'],
    'all' => ['All', 'bx-list-ul'],
  ];
  $count = fn($k) => $k === 'all' ? (int) $counts->sum() : (int) ($counts[$k] ?? 0);
  $statusTag = [
    'pending' => ['Waiting for DOS', 'warn'],
    'approved' => ['Approved', 'on'],
    'rejected' => ['Rejected', 'bad'],
    'cancelled' => ['Cancelled', 'off'],
  ];
  $types = \App\Models\SubjectChangeRequest::TYPES;
@endphp

<div class="sp-page">

  <x-sp.page-header eyebrow="Subjects" title="Subject changes" lede="Adds, drops, swaps and combination changes after a student's first setup. Each one waits here until the Director of Studies approves it, then applies from its effective date.">
    <x-slot:actions>
      <a href="{{ route('subjects.assign') }}" class="sp-button sp-quiet"><i class="bx bx-user-check"></i> Assign subjects</a>
      <a href="{{ route('subjects.combinations.index') }}" class="sp-button sp-plain"><i class="bx bx-layer"></i> Combinations</a>
    </x-slot:actions>
  </x-sp.page-header>

  @if (!$canApprove && $count('pending'))
    <div class="sp-note" role="note"><i class="bx bx-info-circle" aria-hidden="true"></i><div><strong>Only the Director of Studies approves changes</strong><p>You can see every request and cancel the ones you sent.</p></div></div>
  @endif

  <div class="chg-filter">
    <nav class="sp-seg" aria-label="Filter by status">
      @foreach ($tabs as $key => [$label, $icon])
        <a href="{{ route('subjects.changes', ['status' => $key]) }}" @if ($status === $key) aria-current="page" @endif>
          <i class="bx {{ $icon }}" aria-hidden="true"></i> {{ $label }} <span class="n">{{ number_format($count($key)) }}</span>
        </a>
      @endforeach
    </nav>
  </div>

  @if ($requests->isEmpty())
    <x-sp.empty :icon="$status === 'pending' ? 'bx-check-double' : 'bx-inbox'"
      :title="$status === 'pending' ? 'Nothing waiting' : 'No ' . strtolower($tabs[$status][0]) . ' changes'"
      :text="$status === 'pending' ? 'New requests from a student\'s Subjects tab show up here.' : 'Changes appear here once they reach this status.'" />
  @else
    <div class="chg-list">
      @foreach ($requests as $r)
        @php
          $st = $r->student;
          $name = $st ? trim($st->first_name . ' ' . $st->surname) : 'Removed student';
          [$tagLabel, $tagPill] = $statusTag[$r->status] ?? [ucfirst($r->status), 'off'];
          $mine = (int) $r->requested_by === (int) auth()->id();
          $pending = $r->status === 'pending';
        @endphp
        <article class="chg" id="change-{{ $r->id }}">
          <div>
            <div class="chg-who">
              @if ($st)
                <a href="{{ route('students.show', $st->id) }}#subjects">{{ $name }}</a>
              @else
                <strong>{{ $name }}</strong>
              @endif
              <small>{{ $st?->class?->display_name ?? '—' }} · {{ $r->academic_year }}</small>
            </div>
            <div class="chg-what">
              <span class="kind">{{ $types[$r->type] ?? ucfirst($r->type) }}</span>
              <span>@include('content.students.partials.subjects-change-summary', ['r' => $r])</span>
            </div>
            @if ($r->reason)<p class="chg-reason">“{{ $r->reason }}”</p>@endif
            <div class="chg-meta">
              <span><i class="bx bx-calendar"></i>From {{ $r->effective_date?->format('j M Y') ?? '—' }}</span>
              <span><i class="bx bx-user"></i>Asked by {{ $r->requester?->name ?? 'someone' }}, {{ $r->created_at?->diffForHumans() }}</span>
              @if (!$pending && $r->reviewer)
                <span><i class="bx bx-check-shield"></i>{{ $tagLabel }} by {{ $r->reviewer->name }}, {{ $r->reviewed_at?->diffForHumans() }}</span>
              @endif
            </div>
            @if ($r->review_note)<div class="chg-note"><strong>Note:</strong> {{ $r->review_note }}</div>@endif
          </div>

          <div class="chg-side">
            <span class="sp-pill {{ $tagPill }}">{{ $tagLabel }}</span>
            @if ($pending)
              <div class="chg-actions">
                @if ($canApprove)
                  <button type="button" class="sp-button sp-go sp-sm" data-open="approve-{{ $r->id }}"><i class="bx bx-check"></i> Approve</button>
                  <button type="button" class="sp-button sp-quiet sp-sm" data-open="reject-{{ $r->id }}"><i class="bx bx-x"></i> Reject</button>
                @endif
                @if ($canApprove || $mine)
                  <form method="POST" action="{{ route('subjects.changes.cancel', $r->id) }}">
                    @csrf
                    <button type="submit" class="sp-button sp-plain sp-sm">Cancel</button>
                  </form>
                @endif
              </div>
            @endif
          </div>

          @if ($pending && $canApprove)
            <form method="POST" action="{{ route('subjects.changes.approve', $r->id) }}" class="chg-form" id="approve-{{ $r->id }}">
              @csrf
              <input type="text" name="note" class="sp-ctl" maxlength="500" placeholder="Note for the teacher (optional)" aria-label="Approval note">
              <button type="submit" class="sp-button sp-go sp-sm"><i class="bx bx-check"></i> Approve from {{ $r->effective_date?->format('j M') }}</button>
            </form>
            <form method="POST" action="{{ route('subjects.changes.reject', $r->id) }}" class="chg-form" id="reject-{{ $r->id }}">
              @csrf
              <input type="text" name="note" class="sp-ctl" maxlength="500" required placeholder="Why is this rejected?" aria-label="Reason for rejecting">
              <button type="submit" class="sp-button sp-danger sp-sm"><i class="bx bx-x"></i> Reject</button>
            </form>
          @endif
        </article>
      @endforeach
    </div>

    <x-sp.pager :paginator="$requests" />
  @endif
</div>

<script>
  document.addEventListener('click', function (e) {
    const btn = e.target.closest('[data-open]');
    if (!btn) return;
    const card = btn.closest('.chg');
    const target = document.getElementById(btn.dataset.open);
    const wasOpen = target.classList.contains('is-open');
    card.querySelectorAll('.chg-form').forEach(f => f.classList.remove('is-open'));
    if (!wasOpen) {
      target.classList.add('is-open');
      target.querySelector('input[name="note"]').focus();
    }
  });
</script>
@endsection
