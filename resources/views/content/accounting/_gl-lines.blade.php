{{--
  Entry lines for one account in the general ledger, laid on the same column grid as the
  account rows so each amount sits under its heading. Used when an account opens in place
  (a page at a time) and for the print-everything view. Needs $rows; $first and $carry add
  the opening row.
--}}
@php
  $gf = fn($n) => number_format((float) $n, 0);
  $gb = fn($n) => ((float) $n < 0 ? '−' : '').number_format(abs((float) $n), 0);
@endphp
@if ($first ?? false)
  <div class="gll gll-bf">
    <span class="gll-thread"></span>
    <span class="gll-date"></span>
    <span class="gll-desc"><span class="gll-memo">Opening balance</span></span>
    <span class="gl-c-trail"></span>
    <span class="gl-c-open"></span>
    <span class="gl-c-dr"></span>
    <span class="gl-c-cr"></span>
    <span class="gll-amt"></span>
    <span class="gl-num gll-bal {{ ($carry ?? 0) < 0 ? 'is-neg' : '' }}">{{ $gb($carry ?? 0) }}</span>
  </div>
@endif
@foreach ($rows as $l)
  @php
    $url = route('accounting.journal.show', $l->entry_id);
    $d = \Carbon\Carbon::parse($l->entry_date);
  @endphp
  <div class="gll" data-href="{{ $url }}">
    <span class="gll-thread"></span>
    <span class="gll-date"><b>{{ $d->format('d M') }}</b><small>{{ $d->format('Y') }}</small></span>
    <span class="gll-desc">
      <span class="gll-memo">{{ $l->line_memo ?: ($l->memo ?: '—') }}</span>
      <span class="gll-meta">
        <a href="{{ $url }}" class="jnl-entry-no">{{ $l->entry_no }}</a>
        @if ($l->student_name)<span><i class="bx bx-user" aria-hidden="true"></i> {{ $l->student_name }}</span>@endif
        @if ($l->reference)<span class="jnl-ref">{{ $l->reference }}</span>@endif
        @if ($l->reverses_id ?? null)<span class="jnl-tag is-rev">Reversal</span>@elseif ($l->reversed_by_id ?? null)<span class="jnl-tag is-rev">Reversed</span>@endif
      </span>
    </span>
    <span class="gl-c-trail"></span>
    <span class="gl-c-open"></span>
    <span class="gl-num gl-c-dr {{ $l->debit > 0 ? 'is-dr' : 'is-zero' }}">{{ $l->debit > 0 ? $gf($l->debit) : '—' }}</span>
    <span class="gl-num gl-c-cr {{ $l->credit > 0 ? 'is-cr' : 'is-zero' }}">{{ $l->credit > 0 ? $gf($l->credit) : '—' }}</span>
    <span class="gl-num gll-amt {{ $l->debit > 0 ? 'is-dr' : 'is-cr' }}">{{ $l->debit > 0 ? 'Dr '.$gf($l->debit) : 'Cr '.$gf($l->credit) }}</span>
    <span class="gl-num gll-bal {{ $l->balance < 0 ? 'is-neg' : '' }}">{{ $gb($l->balance) }}</span>
  </div>
@endforeach
