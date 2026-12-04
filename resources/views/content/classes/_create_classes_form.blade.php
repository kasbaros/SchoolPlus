{{-- Create class form. Lives in the classes side panel (index.blade.php), which submits it over fetch. --}}
<form id="createClassForm" class="cls-form" action="{{ route('classes.store') }}" method="POST" novalidate>
  @csrf

  <div class="sp-inline-alert" id="createFormErrors" role="alert" @unless ($errors->has('duplicate')) hidden @endunless>
    <i class="bx bx-error-circle" aria-hidden="true"></i><span>{{ $errors->first('duplicate') }}</span>
  </div>

  <div class="sp-fld">
    <label for="create-level">Level <span class="req" aria-hidden="true">*</span></label>
    <select name="level" id="create-level" class="sp-ctl @error('level') is-bad @enderror" required>
      <option value="">Choose a level</option>
      @foreach ($filteredLevels as $level)
        <option value="{{ $level }}" @selected(old('level') == $level)>{{ $level }}</option>
      @endforeach
    </select>
    @error('level')<p class="sp-err">{{ $message }}</p>@enderror
  </div>

  <div class="sp-fld">
    <label for="create-name">Stream name <span class="req" aria-hidden="true">*</span></label>
    <input type="text" name="name" id="create-name" class="sp-ctl @error('name') is-bad @enderror" placeholder="East, Blue, or Main" value="{{ old('name') }}" maxlength="255" required aria-describedby="create-name-hint">
    <p class="sp-hint" id="create-name-hint">Use “Main” when the level has only one class.</p>
    @error('name')<p class="sp-err">{{ $message }}</p>@enderror
  </div>

  <div class="sp-fld">
    <label for="create-class-teacher">Class teacher <span class="opt">optional</span></label>
    <select name="class_teacher_id" id="create-class-teacher" class="sp-ctl">
      <option value="">No class teacher yet</option>
      @foreach ($teachers ?? [] as $teacher)
        <option value="{{ $teacher->id }}" @selected(old('class_teacher_id') == $teacher->id)>{{ $teacher->name }}</option>
      @endforeach
    </select>
  </div>

  <div class="cls-two">
    <div class="sp-fld">
      <label for="create-building">Building <span class="opt">optional</span></label>
      <input type="text" name="building" id="create-building" class="sp-ctl" placeholder="Main block" value="{{ old('building') }}">
    </div>
    <div class="sp-fld">
      <label for="create-room">Room <span class="opt">optional</span></label>
      <input type="text" name="room" id="create-room" class="sp-ctl" placeholder="Room 101" value="{{ old('room') }}">
    </div>
  </div>

  <div class="sp-fld">
    <label for="create-capacity">Capacity <span class="opt">optional</span></label>
    <input type="number" name="capacity" id="create-capacity" class="sp-ctl" placeholder="Most students the room holds" min="1" inputmode="numeric" value="{{ old('capacity') }}">
  </div>

  <div class="cls-actions">
    <button type="button" class="sp-button sp-quiet" data-bs-dismiss="offcanvas">Cancel</button>
    <button type="submit" class="sp-button sp-go"><i class="bx bx-plus" aria-hidden="true"></i> Create class</button>
  </div>
</form>
