{{--<form method="POST" id="{{ $formId }}" action="{{ $action }}">--}}
{{--  @csrf--}}

{{--  <div class="fotm-group mb-2">--}}
{{--    <label for="{{ $termInputId }}">Term: <small class="text-muted">Select from current academic year terms</small></label>--}}
{{--    <select id="{{ $termInputId }}" name="term_id" class="form-control">--}}
{{--      @foreach($terms->sortBy('type')->unique('type') as $term)--}}
{{--        <option--}}
{{--          value="{{ $term->id }}"--}}
{{--          {{ (isset($feesStructure) && $feesStructure->term_id == $term->id) ? 'selected' : '' }}>--}}
{{--          {{ $term->type }}--}}
{{--        </option>--}}
{{--      @endforeach--}}
{{--    </select>--}}
{{--  </div>--}}

{{--  <div class="fotm-group mb-2">--}}
{{--    <label for="{{ $classLevelInputId }}">Class Level:</label>--}}
{{--    <select id="{{ $classLevelInputId }}" name="class_level" class="form-control">--}}
{{--      @foreach($distinctLevels as $level)--}}
{{--        <option--}}
{{--          value="{{ $level }}" {{ (isset($feesStructure) && $feesStructure->class_level == $level) ? 'selected' : '' }}>--}}
{{--          {{ $levelMappings[$level] }}--}}
{{--        </option>--}}
{{--      @endforeach--}}
{{--    </select>--}}
{{--  </div>--}}

{{--  <div class="fotm-group mb-2">--}}
{{--    <label for="{{ $scholarTypeInputId ?? 'scholar_type' }}">Section:</label>--}}
{{--    <select id="{{ $scholarTypeInputId ?? 'scholar_type' }}" name="scholar_type" class="form-control">--}}
{{--      <option value="day" {{ (isset($feesStructure) && $feesStructure->scholar_type == 'day') ? 'selected' : '' }}>--}}
{{--        Day--}}
{{--      </option>--}}
{{--      <option--}}
{{--        value="boarding" {{ (isset($feesStructure) && $feesStructure->scholar_type == 'boarding') ? 'selected' : '' }}>--}}
{{--        Boarding--}}
{{--      </option>--}}
{{--    </select>--}}
{{--  </div>--}}

{{--  <!-- Conditionally Show Scholar Segment Field -->--}}
{{--  @if ($schoolType === 'secondary')--}}
{{--    <div class="fotm-group mb-2">--}}
{{--      <label for="{{ $scholarSegmentInputId ?? 'scholar_segment' }}">Student Type:</label>--}}
{{--      <select id="{{ $scholarSegmentInputId ?? 'scholar_segment' }}" name="scholar_segment" class="form-control">--}}
{{--        <option--}}
{{--          value="Default" {{ (isset($feesStructure) && $feesStructure->scholar_segment === 'Default') ? 'selected' : '' }}>--}}
{{--          Default--}}
{{--        </option>--}}
{{--        <option--}}
{{--          value="USE" {{ (isset($feesStructure) && $feesStructure->scholar_segment === 'USE') ? 'selected' : '' }}>--}}
{{--          USE--}}
{{--        </option>--}}
{{--        <option--}}
{{--          value="Non-USE" {{ (isset($feesStructure) && $feesStructure->scholar_segment === 'Non-USE') ? 'selected' : '' }}>--}}
{{--          Non-USE--}}
{{--        </option>--}}
{{--        <option--}}
{{--          value="UPOLET" {{ (isset($feesStructure) && $feesStructure->scholar_segment === 'UPOLET') ? 'selected' : '' }}>--}}
{{--          UPOLET--}}
{{--        </option>--}}
{{--        <option--}}
{{--          value="Non-UPOLET" {{ (isset($feesStructure) && $feesStructure->scholar_segment === 'Non-UPOLET') ? 'selected' : '' }}>--}}
{{--          Non-UPOLET--}}
{{--        </option>--}}
{{--      </select>--}}
{{--    </div>--}}
{{--  @endif--}}

{{--  <div class="fotm-group mb-2">--}}
{{--    <label for="{{ $amountInputId }}">Amount:</label>--}}
{{--    <input type="number" id="{{ $amountInputId }}" name="amount" class="form-control" required--}}
{{--           value="{{ ($isCreateMode ?? false) ? '' : ($feesStructure->amount ?? '') }}">--}}
{{--  </div>--}}

{{--  <div class="fotm-group mb-2">--}}
{{--    <label for="{{ $yearInputId }}">Academic Year:</label>--}}
{{--    <select id="{{ $yearInputId }}" name="year" class="form-control" required>--}}
{{--      @if(isset($currentAcademicYear) && $currentAcademicYear)--}}
{{--        @php--}}
{{--          // Extract the first year from academic year format (e.g., "2025/2026" -> 2025)--}}
{{--          $academicYearParts = explode('/', $currentAcademicYear);--}}
{{--          $academicYear = (int)$academicYearParts[0];--}}
{{--        @endphp--}}
{{--        <option value="{{ $academicYear }}" selected>{{ $currentAcademicYear }}</option>--}}
{{--      @else--}}
{{--        @php--}}
{{--          $currentYear = now()->year;--}}
{{--        @endphp--}}
{{--        <option value="{{ $currentYear }}" selected>{{ $currentYear }}</option>--}}
{{--      @endif--}}
{{--    </select>--}}
{{--  </div>--}}

{{--  <br>--}}
{{--  <button type="submit" class="btn btn-primary me-2">{{ $buttonText }}</button>--}}
{{--  <button type="button" class="btn btn-secondary" onclick="{{ $cancelAction }}">{{ $cancelText }}</button>--}}
{{--</form>--}}

<form method="POST" id="{{ $formId }}" action="{{ $action }}">
  @csrf

  <div class="fotm-group mb-2">
    <label for="{{ $termInputId }}">Term: <small class="text-muted">Select from current academic year
        terms</small></label>
    <select id="{{ $termInputId }}" name="term_id" class="form-control">
      @foreach($terms->sortBy('type')->unique('type') as $term)
        <option
          value="{{ $term->id }}"
          {{ (isset($feesStructure) && $feesStructure->term_id == $term->id) ? 'selected' : '' }}>
          {{ $term->type }}
        </option>
      @endforeach
    </select>
  </div>

  <div class="fotm-group mb-2">
    <label for="{{ $classLevelInputId }}">Class Level:</label>
    <select id="{{ $classLevelInputId }}" name="class_level" class="form-control">
      @foreach($distinctLevels as $level)
        <option
          value="{{ $level }}" {{ (isset($feesStructure) && $feesStructure->class_level == $level) ? 'selected' : '' }}>
          {{ $levelMappings[$level] }}
        </option>
      @endforeach
    </select>
  </div>

  <div class="fotm-group mb-2">
    <label for="{{ $scholarTypeInputId ?? 'scholar_type' }}">Section:</label>
    <select id="{{ $scholarTypeInputId ?? 'scholar_type' }}" name="scholar_type" class="form-control">
      <option value="day" {{ (isset($feesStructure) && $feesStructure->scholar_type == 'day') ? 'selected' : '' }}>
        Day
      </option>
      <option
        value="boarding" {{ (isset($feesStructure) && $feesStructure->scholar_type == 'boarding') ? 'selected' : '' }}>
        Boarding
      </option>
    </select>
  </div>

  <!-- Conditionally Show Scholar Segment Field -->
  @if ($schoolType === 'secondary')
    <div class="fotm-group mb-2">
      <label for="{{ $scholarSegmentInputId ?? 'scholar_segment' }}">Student Type:</label>
      <select id="{{ $scholarSegmentInputId ?? 'scholar_segment' }}" name="scholar_segment" class="form-control">
        <option
          value="Default" {{ (isset($feesStructure) && $feesStructure->scholar_segment === 'Default') ? 'selected' : '' }}>
          Default
        </option>
        <option
          value="USE" {{ (isset($feesStructure) && $feesStructure->scholar_segment === 'USE') ? 'selected' : '' }}>
          USE
        </option>
        <option
          value="Non-USE" {{ (isset($feesStructure) && $feesStructure->scholar_segment === 'Non-USE') ? 'selected' : '' }}>
          Non-USE
        </option>
        <option
          value="UPOLET" {{ (isset($feesStructure) && $feesStructure->scholar_segment === 'UPOLET') ? 'selected' : '' }}>
          UPOLET
        </option>
        <option
          value="Non-UPOLET" {{ (isset($feesStructure) && $feesStructure->scholar_segment === 'Non-UPOLET') ? 'selected' : '' }}>
          Non-UPOLET
        </option>
      </select>
    </div>
  @endif

  <div class="fotm-group mb-2">
    <label for="{{ $amountInputId }}">Amount:</label>
    <input type="number" id="{{ $amountInputId }}" name="amount" class="form-control" required
           value="{{ ($isCreateMode ?? false) ? '' : ($feesStructure->amount ?? '') }}">
  </div>

  <div class="fotm-group mb-2">
    <label for="{{ $yearInputId }}">Academic Year:</label>
    <select id="{{ $yearInputId }}" name="year" class="form-control" required>
      @if(isset($currentAcademicYear) && $currentAcademicYear)
        @php
          // Extract the first year from academic year format (e.g., "2025/2026" -> 2025)
          $academicYearParts = explode('/', $currentAcademicYear);
          $academicYear = (int)$academicYearParts[0];
        @endphp
        <option value="{{ $academicYear }}" selected>{{ $currentAcademicYear }}</option>
      @else
        @php
          $currentYear = now()->year;
        @endphp
        <option value="{{ $currentYear }}" selected>{{ $currentYear }}</option>
      @endif
    </select>
  </div>

  <br>
  <button type="submit" class="btn btn-primary me-2">{{ $buttonText }}</button>
  <button type="button" class="btn btn-secondary" onclick="{{ $cancelAction }}">{{ $cancelText }}</button>
</form>
