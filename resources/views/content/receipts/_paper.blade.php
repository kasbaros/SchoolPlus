{{--
  One receipt, A5. Shared by the print view and the PDF (dompdf), so layout uses
  tables and plain CSS only. Expects $receipt, $school, $logo, $address, $words,
  $reprint, $termLabel, $paidOn, and $copyLabel ("Parent copy" / "School copy").
--}}
@php
  $student = $receipt->student;
  $ugx = fn ($v) => number_format((float) $v, 0);
  $isCopy = $reprint > 0;
@endphp
<div class="rc-paper {{ $receipt->isCancelled() ? 'is-cancelled' : '' }}">
  @if ($receipt->isCancelled())
    <div class="rc-void">CANCELLED</div>
  @endif

  <table class="rc-head">
    <tr>
      @if ($logo)
        <td class="rc-logo"><img src="{{ $logo }}" alt=""></td>
      @endif
      <td class="rc-school">
        <div class="rc-school-name">{{ $school->name }}</div>
        @if ($address)<div class="rc-muted">{{ $address }}</div>@endif
        @if ($school->email)<div class="rc-muted">{{ $school->email }}</div>@endif
      </td>
      <td class="rc-title">
        <div class="rc-word">RECEIPT</div>
        <div class="rc-no">No. {{ $receipt->number }}</div>
        <div class="rc-tag">{{ $isCopy ? 'COPY · reprint ' . $reprint : 'ORIGINAL' }}{{ !empty($copyLabel) ? ' · ' . $copyLabel : '' }}</div>
      </td>
    </tr>
  </table>

  <table class="rc-amount">
    <tr>
      <td>
        <div class="rc-label">Amount received</div>
        <div class="rc-big">UGX {{ $ugx($receipt->amount) }}</div>
        <div class="rc-words">{{ $words }}</div>
      </td>
      <td class="rc-date">
        <div class="rc-label">Date paid</div>
        <div class="rc-strong">{{ $paidOn->format('j M Y') }}</div>
      </td>
    </tr>
  </table>

  <table class="rc-grid">
    <tr><th>Student</th><td><strong>{{ $student?->full_name ?? trim(($student?->first_name ?? '') . ' ' . ($student?->surname ?? '')) }}</strong>{{ $student?->student_code ? ' · ' . $student->student_code : '' }}</td></tr>
    <tr><th>Class</th><td>{{ $student?->class?->display_name ?? '—' }}{{ $termLabel ? ' · ' . $termLabel : '' }}</td></tr>
    <tr><th>Paid by</th><td>{{ $receipt->payer_name ?: ($student?->parent_guardian ?: '—') }}{{ $receipt->payer_phone ? ' · ' . $receipt->payer_phone : '' }}</td></tr>
    <tr><th>Method</th><td>{{ $receipt->method_name }}{{ $receipt->external_ref ? ' · Ref ' . $receipt->external_ref : '' }}</td></tr>
    <tr><th>Being</th><td>School fees{{ $termLabel ? ' for ' . $termLabel : '' }}</td></tr>
  </table>

  <table class="rc-balance">
    <tr>
      @if ((float) $receipt->excess_amount > 0)
        <td><span class="rc-label">Credit held for next fees</span> <strong>UGX {{ $ugx($receipt->excess_amount) }}</strong></td>
      @else
        <td><span class="rc-label">Balance remaining after this payment</span> <strong>UGX {{ $ugx(max((float) $receipt->balance_after, 0)) }}</strong></td>
      @endif
    </tr>
  </table>

  @if ($receipt->isCancelled())
    <p class="rc-cancel-note">Cancelled on {{ $receipt->cancelled_at?->format('j M Y') }}{{ $receipt->canceller ? ' by ' . $receipt->canceller->name : '' }}: {{ $receipt->cancel_reason }}</p>
  @endif

  <table class="rc-sign">
    <tr>
      <td>
        <div class="rc-label">Received by</div>
        <div class="rc-strong">{{ $receipt->received_by_name }}</div>
      </td>
      <td class="rc-sigline">
        <div class="rc-line"></div>
        <div class="rc-label">Signature &amp; stamp</div>
      </td>
    </tr>
  </table>

  <div class="rc-foot">
    Issued {{ $receipt->issued_at->format('j M Y, H:i') }}
    @if ($receipt->issued_late) · numbered when first printed, for a payment of {{ $paidOn->format('j M Y') }}@endif
    · Keep this receipt as proof of payment.
  </div>
</div>
