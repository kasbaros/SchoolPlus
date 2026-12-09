@extends('layouts/contentNavbarLayout')

@section('title', 'Receipt ' . $receipt->number)

@php
  $student = $receipt->student;
  $ugx = fn ($v) => 'UGX ' . number_format((float) $v, 0);
@endphp

@section('page-style')
<style>
  @include('content.receipts._paper-styles')
  .rcv { display: grid; grid-template-columns: minmax(0, 1fr) 20rem; gap: 1.25rem; align-items: start; }
  @media (max-width: 1199.98px) { .rcv { grid-template-columns: 1fr; } }
  .rcv-stage { border-radius: 1rem; padding: 1.25rem; background: rgba(15, 23, 42, .05); box-shadow: inset 0 0 0 1px rgba(15, 23, 42, .06);
    display: flex; justify-content: center; overflow: auto; }
  body[data-theme="dark"] .rcv-stage { background: rgba(226, 232, 240, .05); box-shadow: inset 0 0 0 1px rgba(226, 232, 240, .08); }
  .rcv-stage .rc-paper { box-shadow: 0 1px 2px rgba(15, 23, 42, .08), 0 18px 40px -18px rgba(15, 23, 42, .35); border-radius: 2px; flex: none; }
  @media (max-width: 640px) { .rcv-stage { padding: .5rem; } .rcv-stage .rc-paper { zoom: .62; } }
  .rcv-side { display: grid; gap: 1rem; }
  .rcv-facts { margin: 0; display: grid; grid-template-columns: auto 1fr; gap: .45rem .9rem; font-size: .85rem; }
  .rcv-facts dt { color: var(--tk-muted, #64748B); font-weight: 500; }
  .rcv-facts dd { margin: 0; font-weight: 600; text-align: right; font-variant-numeric: tabular-nums; }
  .rcv-chip { display: inline-flex; align-items: center; gap: .3rem; padding: .2rem .6rem; border-radius: 999px; font-size: .75rem; font-weight: 700; }
  .rcv-chip.ok { background: rgba(21, 128, 61, .1); color: #15803D; }
  .rcv-chip.void { background: rgba(185, 28, 28, .1); color: #B91C1C; }
  body[data-theme="dark"] .rcv-chip.ok { color: #4ADE80; }
  body[data-theme="dark"] .rcv-chip.void { color: #FCA5A5; }
  .rcv-actions { display: flex; flex-wrap: wrap; gap: .5rem; }
  .rcv-cancel textarea { min-height: 4.5rem; }
  .rcv-cancel small { display: block; color: var(--tk-muted, #64748B); font-size: .75rem; margin: .4rem 0 .75rem; line-height: 1.45; }
  .rcv-frame { position: fixed; width: 0; height: 0; border: 0; visibility: hidden; }
</style>
@endsection

@section('content')
<x-sp.page-header eyebrow="Receipts" :title="'Receipt ' . $receipt->number"
  lede="{{ $student?->full_name }} · {{ $ugx($receipt->amount) }} paid {{ $paidOn->format('j M Y') }}">
  <x-slot:actions>
    <div class="rcv-actions">
      <button type="button" class="btn btn-primary" data-rc-print="1"><i class="bx bx-printer me-1"></i>Print</button>
      <button type="button" class="btn btn-outline-primary" data-rc-print="2"><i class="bx bx-copy me-1"></i>Print with school copy</button>
      <a class="btn btn-outline-secondary" href="{{ route('receipts.pdf', $receipt) }}"><i class="bx bx-download me-1"></i>PDF</a>
    </div>
  </x-slot:actions>
</x-sp.page-header>

<div class="rcv">
  <div class="rcv-stage" aria-label="Receipt preview">
    @include('content.receipts._paper', ['copyLabel' => null])
  </div>

  <div class="rcv-side">
    <x-sp.box title="About this receipt" id="rcvAboutH">
      <dl class="rcv-facts">
        <dt>Status</dt>
        <dd>
          @if ($receipt->isCancelled())
            <span class="rcv-chip void"><i class="bx bx-block"></i>Cancelled</span>
          @else
            <span class="rcv-chip ok"><i class="bx bx-check"></i>Issued</span>
          @endif
        </dd>
        <dt>Issued</dt><dd>{{ $receipt->issued_at->format('j M Y, H:i') }}</dd>
        <dt>Printed</dt><dd>{{ $receipt->print_count ? $receipt->print_count . ' ' . \Illuminate\Support\Str::plural('time', $receipt->print_count) : 'Not yet' }}</dd>
        <dt>Came in by</dt><dd>{{ ['desk' => 'Fees desk', 'api' => 'MSACCO', 'bulk' => 'Bulk upload', 'backfill' => 'Earlier payment'][$receipt->channel] ?? $receipt->channel }}</dd>
        @if ($receipt->isCancelled())
          <dt>Cancelled</dt><dd>{{ $receipt->cancelled_at?->format('j M Y') }}{{ $receipt->canceller ? ' · ' . $receipt->canceller->name : '' }}</dd>
        @endif
      </dl>
      @if ($receipt->print_count)
        <p class="small text-muted mt-3 mb-0">Prints from now on are stamped “COPY”.</p>
      @endif
      <div class="rcv-actions mt-3">
        @if ($student)
          <a class="btn btn-sm btn-outline-secondary" href="{{ route('students.statements', $student->id) }}"><i class="bx bx-spreadsheet me-1"></i>Statement</a>
        @endif
        @can('view receipts')
          <a class="btn btn-sm btn-outline-secondary" href="{{ route('receipts.index') }}"><i class="bx bx-list-ul me-1"></i>All receipts</a>
        @endcan
      </div>
    </x-sp.box>

    @if ($canCancel)
      <x-sp.box title="Cancel this receipt" id="rcvCancelH" class="rcv-cancel">
        <form method="POST" action="{{ route('receipts.cancel', $receipt) }}"
              data-sp-confirm="The payment of {{ $ugx($receipt->amount) }} is reversed on {{ $student?->first_name }}'s statement and the receipt is stamped CANCELLED. Its number stays in the sequence."
              data-sp-confirm-level="danger" data-sp-confirm-title="Cancel receipt {{ $receipt->number }}?" data-sp-confirm-button="Cancel receipt">
          @csrf
          <label for="rcvReason" class="form-label small fw-semibold">Reason</label>
          <textarea id="rcvReason" name="reason" class="form-control @error('reason') is-invalid @enderror" maxlength="255" required
                    placeholder="e.g. Recorded twice, wrong student, cheque bounced">{{ old('reason') }}</textarea>
          @error('reason')<div class="invalid-feedback">{{ $message }}</div>@enderror
          <small>Only for this term's payments. The reversal is dated today and shows on the statement.</small>
          <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bx bx-block me-1"></i>Cancel receipt</button>
        </form>
      </x-sp.box>
    @endif
  </div>
</div>

<iframe class="rcv-frame" id="rcvFrame" title="Receipt print" aria-hidden="true" tabindex="-1"></iframe>
@endsection

@section('page-script')
<script>
(function () {
  var frame = document.getElementById('rcvFrame');
  var base = @json(route('receipts.print', $receipt));
  function print(copies) { frame.src = base + '?copies=' + copies + '&t=' + Date.now(); }
  document.querySelectorAll('[data-rc-print]').forEach(function (b) {
    b.addEventListener('click', function () { print(b.getAttribute('data-rc-print')); });
  });
  @if ($autoPrint && !$receipt->isCancelled())
    print(1);
  @endif
})();
</script>
@endsection
