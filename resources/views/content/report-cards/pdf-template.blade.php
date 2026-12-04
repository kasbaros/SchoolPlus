<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <title>Report Card - {{ $student->first_name }} {{ $student->surname }}</title>
  <style>
    /* Reset & Base */
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    @page {
      margin: 8mm;
      size: A4 portrait;
    }

    body {
      font-family: 'DejaVu Sans', Arial, Helvetica, sans-serif;
      font-size: 10px;
      line-height: 1.3;
      color: #333;
      background: #fff;
    }

    /* Report Card Container */
    .report-card {
      width: 100%;
      max-width: 190mm;
      margin: 0 auto;
      border: 2px solid #1a365d;
      padding: 0;
    }

    /* Header Section */
    .header {
      background: linear-gradient(135deg, #1a365d 0%, #2c5282 100%);
      background: #1a365d;
      color: white;
      padding: 12px 15px;
      text-align: center;
      position: relative;
    }

    .school-logo {
      position: absolute;
      left: 15px;
      top: 50%;
      transform: translateY(-50%);
      width: 55px;
      height: 55px;
      background: #fff;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
    }

    .school-logo img {
      max-width: 45px;
      max-height: 45px;
    }

    .school-name {
      font-size: 18px;
      font-weight: bold;
      text-transform: uppercase;
      letter-spacing: 1px;
      margin-bottom: 2px;
    }

    .school-motto {
      font-size: 9px;
      font-style: italic;
      opacity: 0.9;
      margin-bottom: 3px;
    }

    .school-contacts {
      font-size: 8px;
      opacity: 0.85;
    }

    .report-title {
      background: #2c5282;
      color: white;
      text-align: center;
      padding: 6px;
      font-size: 13px;
      font-weight: bold;
      text-transform: uppercase;
      letter-spacing: 2px;
      border-top: 1px solid #4a90d9;
    }

    /* Student Info Section */
    .student-info {
      display: table;
      width: 100%;
      border-collapse: collapse;
      background: #f8fafc;
    }

    .info-row {
      display: table-row;
    }

    .info-cell {
      display: table-cell;
      padding: 6px 10px;
      border: 1px solid #e2e8f0;
      vertical-align: middle;
    }

    .info-label {
      font-weight: bold;
      color: #4a5568;
      font-size: 9px;
      width: 22%;
    }

    .info-value {
      color: #1a202c;
      font-size: 10px;
      width: 28%;
    }

    /* Results Table */
    .results-section {
      padding: 8px;
    }

    .section-title {
      background: #edf2f7;
      padding: 6px 10px;
      font-weight: bold;
      font-size: 11px;
      color: #2d3748;
      border-left: 3px solid #3182ce;
      margin-bottom: 8px;
    }

    .results-table {
      width: 100%;
      border-collapse: collapse;
      margin-bottom: 10px;
    }

    .results-table th {
      background: #2c5282;
      color: white;
      padding: 7px 5px;
      font-size: 9px;
      font-weight: bold;
      text-align: center;
      border: 1px solid #1a365d;
      text-transform: uppercase;
    }

    .results-table th.subject-col {
      text-align: left;
      width: 30%;
    }

    .results-table td {
      padding: 6px 5px;
      border: 1px solid #cbd5e0;
      text-align: center;
      font-size: 10px;
    }

    .results-table td.subject-name {
      text-align: left;
      font-weight: 500;
    }

    .results-table tr:nth-child(even) {
      background: #f7fafc;
    }

    .results-table tr:hover {
      background: #edf2f7;
    }

    /* Score styling */
    .score {
      font-weight: bold;
    }

    .score-high {
      color: #276749;
    }

    .score-mid {
      color: #b7791f;
    }

    .score-low {
      color: #c53030;
    }

    .grade {
      font-weight: bold;
      padding: 2px 6px;
      border-radius: 3px;
      display: inline-block;
      min-width: 25px;
    }

    .grade-d1, .grade-d2 {
      background: #c6f6d5;
      color: #276749;
    }

    .grade-c3, .grade-c4 {
      background: #bee3f8;
      color: #2b6cb0;
    }

    .grade-c5, .grade-c6 {
      background: #fefcbf;
      color: #975a16;
    }

    .grade-p7, .grade-p8 {
      background: #fed7aa;
      color: #c05621;
    }

    .grade-f9 {
      background: #fed7d7;
      color: #c53030;
    }

    /* Summary Section */
    .summary-section {
      display: table;
      width: 100%;
      border-collapse: collapse;
      margin-top: 8px;
    }

    .summary-row {
      display: table-row;
    }

    .summary-box {
      display: table-cell;
      width: 25%;
      padding: 8px;
      text-align: center;
      border: 1px solid #e2e8f0;
      background: #f8fafc;
    }

    .summary-box.highlight {
      background: #ebf8ff;
      border-color: #90cdf4;
    }

    .summary-label {
      font-size: 8px;
      color: #718096;
      text-transform: uppercase;
      margin-bottom: 3px;
    }

    .summary-value {
      font-size: 16px;
      font-weight: bold;
      color: #2d3748;
    }

    .summary-value.rank {
      color: #3182ce;
    }

    .summary-value.average {
      color: #276749;
    }

    /* Grading Key */
    .grading-key {
      margin-top: 10px;
      padding: 8px;
      background: #f7fafc;
      border: 1px solid #e2e8f0;
      border-radius: 4px;
    }

    .grading-key-title {
      font-size: 9px;
      font-weight: bold;
      color: #4a5568;
      margin-bottom: 5px;
    }

    .grading-key-items {
      display: table;
      width: 100%;
    }

    .grading-key-item {
      display: table-cell;
      font-size: 8px;
      text-align: center;
      padding: 2px;
    }

    /* Remarks Section */
    .remarks-section {
      margin-top: 10px;
      padding: 8px;
    }

    .remarks-box {
      border: 1px solid #e2e8f0;
      padding: 8px;
      margin-bottom: 8px;
      min-height: 40px;
      background: #fff;
    }

    .remarks-title {
      font-size: 9px;
      font-weight: bold;
      color: #4a5568;
      margin-bottom: 4px;
      border-bottom: 1px solid #e2e8f0;
      padding-bottom: 3px;
    }

    .remarks-content {
      font-size: 10px;
      color: #2d3748;
      font-style: italic;
    }

    /* Signature Section */
    .signatures {
      display: table;
      width: 100%;
      margin-top: 15px;
      padding: 0 8px;
    }

    .signature-box {
      display: table-cell;
      width: 33.33%;
      text-align: center;
      padding: 5px 10px;
    }

    .signature-line {
      border-top: 1px solid #4a5568;
      margin-top: 25px;
      padding-top: 5px;
    }

    .signature-label {
      font-size: 9px;
      color: #4a5568;
    }

    /* Footer */
    .footer {
      background: #edf2f7;
      padding: 8px;
      text-align: center;
      font-size: 8px;
      color: #718096;
      border-top: 1px solid #cbd5e0;
      margin-top: 10px;
    }

    .generated-date {
      font-style: italic;
    }

    /* Utilities */
    .text-center {
      text-align: center;
    }

    .text-right {
      text-align: right;
    }

    .font-bold {
      font-weight: bold;
    }

    .mt-2 {
      margin-top: 8px;
    }

    .mb-2 {
      margin-bottom: 8px;
    }
  </style>
</head>
<body>
<div class="report-card">
  <!-- Header -->
  <div class="header">
    @if($school->logo)
      <div class="school-logo">
        <img src="{{ public_path('storage/' . $school->logo) }}" alt="School Logo">
      </div>
    @endif
    <div class="school-name">{{ $school->name ?? 'School Name' }}</div>
    <div class="school-motto">{{ $school->motto ?? 'Excellence in Education' }}</div>
    <div class="school-contacts">
      {{ $school->address ?? '' }} | Tel: {{ $school->phone ?? '' }} | {{ $school->email ?? '' }}
    </div>
  </div>

  <div class="report-title">
    Academic Report Card
  </div>

  <!-- Student Information -->
  <div class="student-info">
    <div class="info-row">
      <div class="info-cell info-label">Student Name:</div>
      <div
        class="info-cell info-value">{{ $student->first_name }} {{ $student->other_names ?? '' }} {{ $student->surname }}</div>
      <div class="info-cell info-label">Admission No:</div>
      <div class="info-cell info-value">{{ $student->student_code ?? $student->admission_no ?? '-' }}</div>
    </div>
    <div class="info-row">
      <div class="info-cell info-label">Class:</div>
      <div class="info-cell info-value">{{ $class->name_level ?? $class->name }}</div>
      <div class="info-cell info-label">Gender:</div>
      <div class="info-cell info-value">{{ $student->gender ?? '-' }}</div>
    </div>
    <div class="info-row">
      <div class="info-cell info-label">Term:</div>
      <div class="info-cell info-value">{{ $term->name ?? '-' }}</div>
      <div class="info-cell info-label">Year:</div>
      <div class="info-cell info-value">{{ $exam->academic_year ?? date('Y') }}</div>
    </div>
    <div class="info-row">
      <div class="info-cell info-label">Examination:</div>
      <div class="info-cell info-value" colspan="3">{{ $exam->name }}</div>
    </div>
  </div>

  <!-- Results Section -->
  <div class="results-section">
    <div class="section-title">Subject Performance</div>

    <table class="results-table">
      <thead>
      <tr>
        <th class="subject-col">Subject</th>
        <th style="width: 12%;">Score</th>
        <th style="width: 10%;">Grade</th>
        <th style="width: 10%;">Points</th>
        <th style="width: 12%;">Class Avg</th>
        <th style="width: 10%;">Rank</th>
        <th style="width: 16%;">Remarks</th>
      </tr>
      </thead>
      <tbody>
      @php $totalPoints = 0; @endphp
      @foreach($subjects as $subject)
        @php
          $scoreClass = $subject['score'] >= 70 ? 'score-high' : ($subject['score'] >= 50 ? 'score-mid' : 'score-low');
          $gradeClass = 'grade-' . strtolower($subject['grade']);
          $totalPoints += $subject['points'];
        @endphp
        <tr>
          <td class="subject-name">{{ $subject['name'] }}</td>
          <td class="score {{ $scoreClass }}">{{ number_format($subject['score'], 0) }}</td>
          <td><span class="grade {{ $gradeClass }}">{{ $subject['grade'] }}</span></td>
          <td>{{ $subject['points'] }}</td>
          <td>{{ number_format($subject['class_average'], 1) }}</td>
          <td>{{ $subject['subject_rank'] ?? '-' }}</td>
          <td style="font-size: 9px;">{{ $subject['remarks'] }}</td>
        </tr>
      @endforeach
      </tbody>
      <tfoot>
      <tr style="background: #edf2f7; font-weight: bold;">
        <td class="subject-name">TOTAL / AGGREGATE</td>
        <td class="score">{{ number_format($summary['total_score'], 0) }}</td>
        <td colspan="2">{{ $totalPoints }} pts</td>
        <td>{{ $summary['class_average'] }}</td>
        <td>-</td>
        <td></td>
      </tr>
      </tfoot>
    </table>

    <!-- Summary Statistics -->
    <div class="summary-section">
      <div class="summary-row">
        <div class="summary-box">
          <div class="summary-label">Average Score</div>
          <div class="summary-value average">{{ number_format($summary['average'], 1) }}%</div>
        </div>
        <div class="summary-box highlight">
          <div class="summary-label">Class Position</div>
          <div class="summary-value rank">{{ $summary['class_rank'] }} / {{ $summary['total_students'] }}</div>
        </div>
        <div class="summary-box">
          @php
            $__div = $summary['division'] ?? null;
            $__isA = ($exam->education_level ?? null) === 'a_level';
            $__headline = $__div ? ($__isA && $__div !== 'Incomplete' ? ($summary['uace_summary'] ?? $__div) : $__div) : $summary['overall_grade'];
            $__headlineLabel = $__div ? ($__isA ? 'UACE Points' : 'Division') : 'Overall Grade';
          @endphp
          <div class="summary-label">{{ $__headlineLabel }}</div>
          <div class="summary-value">{{ $__headline }}</div>
        </div>
        <div class="summary-box">
          <div class="summary-label">Class Average</div>
          <div class="summary-value">{{ $summary['class_average'] }}%</div>
        </div>
      </div>
    </div>

    <!-- Grading Key -->
    <div class="grading-key">
      <div class="grading-key-title">GRADING KEY</div>
      <div class="grading-key-items">
        <div class="grading-key-item"><span class="grade grade-d1">D1</span> 80-100</div>
        <div class="grading-key-item"><span class="grade grade-d2">D2</span> 70-79</div>
        <div class="grading-key-item"><span class="grade grade-c3">C3</span> 60-69</div>
        <div class="grading-key-item"><span class="grade grade-c4">C4</span> 55-59</div>
        <div class="grading-key-item"><span class="grade grade-c5">C5</span> 50-54</div>
        <div class="grading-key-item"><span class="grade grade-c6">C6</span> 45-49</div>
        <div class="grading-key-item"><span class="grade grade-p7">P7</span> 40-44</div>
        <div class="grading-key-item"><span class="grade grade-p8">P8</span> 35-39</div>
        <div class="grading-key-item"><span class="grade grade-f9">F9</span> 0-34</div>
      </div>
    </div>
  </div>

  <!-- Remarks Section -->
  <div class="remarks-section">
    <div class="remarks-box">
      <div class="remarks-title">Class Teacher's Remarks</div>
      <div class="remarks-content">
        {{ $summary['teacher_remarks'] ?: 'Good performance. Keep up the hard work!' }}
      </div>
    </div>
    <div class="remarks-box">
      <div class="remarks-title">Head Teacher's Remarks</div>
      <div class="remarks-content">
        {{ $summary['head_teacher_remarks'] ?: 'Well done. Continue to excel academically.' }}
      </div>
    </div>
  </div>

  <!-- Signatures -->
  <div class="signatures">
    <div class="signature-box">
      <div class="signature-line">
        <div class="signature-label">Class Teacher</div>
      </div>
    </div>
    <div class="signature-box">
      <div class="signature-line">
        <div class="signature-label">Head Teacher</div>
      </div>
    </div>
    <div class="signature-box">
      <div class="signature-line">
        <div class="signature-label">Parent/Guardian</div>
      </div>
    </div>
  </div>

  <!-- Footer -->
  <div class="footer">
    <div class="generated-date">
      Report generated on {{ $generated_at->format('F d, Y \a\t h:i A') }}
    </div>
    <div>
      Next Term Begins: _________________ | School Fees: _________________
    </div>
  </div>
</div>
</body>
</html>
