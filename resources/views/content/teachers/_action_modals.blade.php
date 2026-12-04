{{-- Shared Deactivate + Delete confirmations. Triggers carry data-action and data-name. --}}
<div class="modal fade sp-dialog" id="tchDeactivateModal" tabindex="-1" aria-labelledby="tchDeactivateTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content" method="POST" action="#" id="tchDeactivateForm">
      @csrf
      <div class="modal-header">
        <div>
          <h2 class="modal-title" id="tchDeactivateTitle">Deactivate <span data-fill="name">teacher</span>?</h2>
          <p>They leave the active roster and their department links are paused. The record and history stay.</p>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div class="sp-fld">
          <label for="tchDeactivateReason">Reason <span class="req" aria-hidden="true">*</span></label>
          <textarea class="sp-ctl" id="tchDeactivateReason" name="deactivation_reason" maxlength="500" rows="3" required
                    placeholder="For example: resigned at the end of Term 2"></textarea>
          <div class="d-flex justify-content-between gap-2">
            <p class="sp-hint">Saved to the audit log.</p>
            <span class="sp-count"><span data-count>0</span>/500</span>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="sp-button sp-plain" data-bs-dismiss="modal">Keep active</button>
        <button type="submit" class="sp-button sp-go" disabled>Deactivate</button>
      </div>
    </form>
  </div>
</div>

<div class="modal fade sp-dialog" id="tchDeleteModal" tabindex="-1" aria-labelledby="tchDeleteTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content" method="POST" action="#" id="tchDeleteForm">
      @csrf
      @method('DELETE')
      <div class="modal-header">
        <div>
          <h2 class="modal-title" id="tchDeleteTitle">Delete <span data-fill="name">teacher</span>?</h2>
          <p>This removes the teacher record for good. It can't be undone.</p>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div class="sp-note">
          <i class="bx bx-info-circle" aria-hidden="true"></i>
          <div><strong>Leaving or on long leave?</strong><p>Deactivate instead. It keeps their history and can be reversed.</p></div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="sp-button sp-plain" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="sp-button sp-danger-solid">Delete teacher</button>
      </div>
    </form>
  </div>
</div>

<script>
  document.addEventListener('DOMContentLoaded', function () {
    ['tchDeactivateModal', 'tchDeleteModal'].forEach(function (id) {
      var modal = document.getElementById(id);
      if (!modal) return;
      document.body.appendChild(modal); // escape stacking contexts so the backdrop sits below it
      modal.addEventListener('show.bs.modal', function (e) {
        var t = e.relatedTarget;
        if (!t) return;
        modal.querySelector('form').setAttribute('action', t.getAttribute('data-action'));
        modal.querySelectorAll('[data-fill="name"]').forEach(function (el) { el.textContent = t.getAttribute('data-name') || 'teacher'; });
        var ta = modal.querySelector('textarea');
        if (ta) { ta.value = ''; ta.dispatchEvent(new Event('input')); }
      });
      modal.addEventListener('shown.bs.modal', function () {
        var f = modal.querySelector('textarea') || modal.querySelector('[type="submit"]');
        if (f) f.focus();
      });
    });
    var ta = document.getElementById('tchDeactivateReason');
    if (ta) {
      var form = document.getElementById('tchDeactivateForm');
      ta.addEventListener('input', function () {
        form.querySelector('[data-count]').textContent = ta.value.length;
        form.querySelector('[type="submit"]').disabled = ta.value.trim() === '';
      });
    }
  });
</script>
