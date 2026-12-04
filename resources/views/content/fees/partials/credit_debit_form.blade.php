{{--<form action="{{ route('fees.credit_debit', ['studentId' => $student->id]) }}" method="POST">--}}
{{--  @csrf--}}
{{--  <div class="mb-3">--}}
{{--    <label for="transaction_type" class="form-label">Transaction Type</label>--}}
{{--    <select name="transaction_type" id="transaction_type" class="form-select" required>--}}
{{--      <option value="uniform_fee">Uniform Fee</option>--}}
{{--      <option value="development_fee">Development Fee</option>--}}
{{--      <option value="functional_fee">Functional Fee</option>--}}
{{--      <option value="bus_contribution">Bus Contribution</option>--}}
{{--      <option value="bursary">Bursary</option>--}}
{{--      <option value="exemptions">Exemptions</option>--}}
{{--      <option value="fees_discount">Fees Discount</option>--}}
{{--      <option value="waiver">Waiver</option>--}}
{{--    </select>--}}
{{--  </div>--}}

{{--  <div class="mb-3">--}}
{{--    <label for="amount" class="form-label">Amount</label>--}}
{{--    <input type="number" name="amount" id="amount" class="form-control" required>--}}
{{--  </div>--}}

{{--  <button type="submit" class="btn btn-primary">Submit</button>--}}
{{--</form>--}}

<!-- Credit/Debit Modal -->
<div class="modal fade" id="creditDebitModal" tabindex="-1" aria-labelledby="creditDebitModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="creditDebitModalLabel">Make Adjustments On Student's Fees</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <form id="creditDebitForm" action="{{ route('fees.credit_debit', ['studentId' => $student->id]) }}"
              method="POST">
          @csrf
          <div class="mb-3">
            <label for="transaction_type" class="form-label">Transaction Type</label>
            <select name="transaction_type" id="transaction_type" class="form-select" required>
              <option value="uniform_fee">Uniform Fee</option>
              <option value="development_fee">Development Fee</option>
              <option value="functional_fee">Functional Fee</option>
              <option value="bus_contribution">Bus Contribution</option>
              <option value="bursary">Bursary</option>
              <option value="exemptions">Exemptions</option>
              <option value="fees_discount">Fees Discount</option>
              <option value="waiver">Waiver</option>
            </select>
          </div>
          <div class="mb-3">
            <label for="amount" class="form-label">Amount</label>
            <input type="number" name="amount" id="amount" class="form-control" required>
          </div>
          <div class="mb-3">
            <label for="payment_date" class="form-label">Date</label>
            <input type="date" name="payment_date" id="payment_date" class="form-control" required>
          </div>
          <input type="hidden" id="student_id" name="student_id" value="">
          <button type="submit" class="btn btn-primary">Submit</button>
        </form>
      </div>
    </div>
  </div>
</div>
