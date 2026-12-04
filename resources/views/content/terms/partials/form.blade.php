@if (isset($term))
  <input type="hidden" name="term_id" value="{{ old('term_id', $term->id) }}">
@endif

<div class="form-row mb-3">
  <div class="form-group col-md-4">
    <label for="start_date">Start Date</label>
    <input type="date" class="form-control" id="start_date" name="start_date"
           value="{{ old('start_date', optional($term)->start_date) }}" required>
    @error('start_date') <span class="text-danger">{{ $message }}</span> @enderror
  </div>
  <div class="form-group col-md-4">
    <label for="end_date">End Date</label>
    <input type="date" class="form-control" id="end_date" name="end_date"
           value="{{ old('end_date', optional($term)->end_date) }}" required>
    @error('end_date') <span class="text-danger">{{ $message }}</span> @enderror
  </div>
  <div class="form-group col-md-4">
    <label for="type">Type</label>
    <select class="form-control" id="type" name="type" required>
      @if ($schoolType === 'tertiary')
        <option value="1st Semester" {{ old('type', optional($term)->type) == '1st Semester' ? 'selected' : '' }}>1st
          Semester
        </option>
        <option value="2nd Semester" {{ old('type', optional($term)->type) == '2nd Semester' ? 'selected' : '' }}>2nd
          Semester
        </option>
      @else
        <option value="1st Term" {{ old('type', optional($term)->type) == '1st Term' ? 'selected' : '' }}>1st Term
        </option>
        <option value="2nd Term" {{ old('type', optional($term)->type) == '2nd Term' ? 'selected' : '' }}>2nd Term
        </option>
        <option value="3rd Term" {{ old('type', optional($term)->type) == '3rd Term' ? 'selected' : '' }}>3rd Term
        </option>
      @endif
    </select>
    @error('type') <span class="text-danger">{{ $message }}</span> @enderror
  </div>
</div>

<button type="submit" class="btn btn-primary">{{ isset($term) ? 'Update Term' : 'Save' }}</button>
