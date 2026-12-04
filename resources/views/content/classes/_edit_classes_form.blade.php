{{-- Edit class form. The classes side panel (index.blade.php) fills it, sets its action and submits it over fetch. --}}
<form id="editClassForm" class="cls-form mb-3" method="POST" novalidate>
  @csrf
  @method('PUT')

  <div class="sp-inline-alert" id="editFormErrors" role="alert" hidden>
    <i class="bx bx-error-circle" aria-hidden="true"></i><span id="editFormErrorMessage"></span>
  </div>

  <div class="sp-fld">
    <label for="edit-level">Level <span class="req" aria-hidden="true">*</span></label>
    <select name="level" id="edit-level" class="sp-ctl" required>
      <option value="">Choose a level</option>
      @foreach ($filteredLevels ?? ['Baby', 'Middle', 'Top', 'P1', 'P2', 'P3', 'P4', 'P5', 'P6', 'P7', 'S1', 'S2', 'S3', 'S4', 'S5', 'S6'] as $level)
        <option value="{{ $level }}">{{ $level }}</option>
      @endforeach
    </select>
  </div>

  <div class="sp-fld">
    <label for="edit-name">Stream name <span class="req" aria-hidden="true">*</span></label>
    <input type="text" name="name" id="edit-name" class="sp-ctl" placeholder="East, Blue, or Main" maxlength="255" required>
  </div>

  <div class="sp-fld">
    <label for="edit-class-teacher">Class teacher <span class="opt">optional</span></label>
    <select name="class_teacher_id" id="edit-class-teacher" class="sp-ctl">
      <option value="">No class teacher</option>
      @foreach ($teachers ?? [] as $teacher)
        <option value="{{ $teacher->id }}">{{ $teacher->name }}</option>
      @endforeach
    </select>
  </div>

  <div class="cls-two">
    <div class="sp-fld">
      <label for="edit-building">Building <span class="opt">optional</span></label>
      <input type="text" name="building" id="edit-building" class="sp-ctl" placeholder="Main block">
    </div>
    <div class="sp-fld">
      <label for="edit-room">Room <span class="opt">optional</span></label>
      <input type="text" name="room" id="edit-room" class="sp-ctl" placeholder="Room 101">
    </div>
  </div>

  <div class="sp-fld">
    <label for="edit-capacity">Capacity <span class="opt">optional</span></label>
    <input type="number" name="capacity" id="edit-capacity" class="sp-ctl" placeholder="Most students the room holds" min="1" inputmode="numeric">
  </div>

  <div class="cls-actions">
    <button type="button" class="sp-button sp-quiet" data-bs-dismiss="offcanvas">Cancel</button>
    <button type="submit" class="sp-button sp-go"><i class="bx bx-check" aria-hidden="true"></i> Save changes</button>
  </div>
</form>
