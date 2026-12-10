{{--@php use Carbon\Carbon; @endphp--}}
{{--  <!DOCTYPE html>--}}
{{--<html>--}}
{{--<head>--}}
{{--  <meta charset="utf-8">--}}
{{--  <title>Attendance Report - {{ $student->first_name }} {{ $student->surname }}</title>--}}
{{--  <style>--}}
{{--    * {--}}
{{--      margin: 0;--}}
{{--      padding: 0;--}}
{{--      box-sizing: border-box;--}}
{{--    }--}}

{{--    body {--}}
{{--      font-family: 'DejaVu Sans', Arial, sans-serif;--}}
{{--      font-size: 11px;--}}
{{--      line-height: 1.5;--}}
{{--      color: #333;--}}
{{--      padding: 20px;--}}
{{--    }--}}

{{--    .header {--}}
{{--      text-align: center;--}}
{{--      margin-bottom: 25px;--}}
{{--      padding-bottom: 15px;--}}
{{--      border-bottom: 2px solid #333;--}}
{{--    }--}}

{{--    .school-name {--}}
{{--      font-size: 20px;--}}
{{--      font-weight: bold;--}}
{{--      margin-bottom: 5px;--}}
{{--    }--}}

{{--    .report-title {--}}
{{--      font-size: 14px;--}}
{{--      color: #666;--}}
{{--    }--}}

{{--    .student-info {--}}
{{--      display: table;--}}
{{--      width: 100%;--}}
{{--      margin-bottom: 20px;--}}
{{--      background: #f8f9fa;--}}
{{--      padding: 15px;--}}
{{--    }--}}

{{--    .student-info-left {--}}
{{--      display: table-cell;--}}
{{--      width: 50%;--}}
{{--      vertical-align: top;--}}
{{--    }--}}

{{--    .student-info-right {--}}
{{--      display: table-cell;--}}
{{--      width: 50%;--}}
{{--      vertical-align: top;--}}
{{--      text-align: right;--}}
{{--    }--}}

{{--    .student-name {--}}
{{--      font-size: 18px;--}}
{{--      font-weight: bold;--}}
{{--      margin-bottom: 5px;--}}
{{--    }--}}

{{--    .info-row {--}}
{{--      margin-bottom: 3px;--}}
{{--      color: #666;--}}
{{--    }--}}

{{--    .summary-grid {--}}
{{--      display: table;--}}
{{--      width: 100%;--}}
{{--      margin-bottom: 20px;--}}
{{--    }--}}

{{--    .summary-card {--}}
{{--      display: table-cell;--}}
{{--      width: 20%;--}}
{{--      text-align: center;--}}
{{--      padding: 15px 10px;--}}
{{--      border: 1px solid #ddd;--}}
{{--    }--}}

{{--    .summary-value {--}}
{{--      font-size: 24px;--}}
{{--      font-weight: bold;--}}
{{--    }--}}

{{--    .summary-value.present {--}}
{{--      color: #28a745;--}}
{{--    }--}}

{{--    .summary-value.absent {--}}
{{--      color: #dc3545;--}}
{{--    }--}}

{{--    .summary-value.late {--}}
{{--      color: #ffc107;--}}
{{--    }--}}

{{--    .summary-value.rate {--}}
{{--      color: #007bff;--}}
{{--    }--}}

{{--    .summary-label {--}}
{{--      font-size: 10px;--}}
{{--      color: #666;--}}
{{--      text-transform: uppercase;--}}
{{--      margin-top: 5px;--}}
{{--    }--}}

{{--    .section-title {--}}
{{--      font-size: 14px;--}}
{{--      font-weight: bold;--}}
{{--      margin: 20px 0 10px 0;--}}
{{--      padding-bottom: 5px;--}}
{{--      border-bottom: 1px solid #ddd;--}}
{{--    }--}}

{{--    table {--}}
{{--      width: 100%;--}}
{{--      border-collapse: collapse;--}}
{{--      margin-bottom: 15px;--}}
{{--    }--}}

{{--    th, td {--}}
{{--      border: 1px solid #ddd;--}}
{{--      padding: 8px;--}}
{{--      text-align: left;--}}
{{--      font-size: 10px;--}}
{{--    }--}}

{{--    th {--}}
{{--      background: #f0f0f0;--}}
{{--      font-weight: bold;--}}
{{--    }--}}

{{--    .badge {--}}
{{--      display: inline-block;--}}
{{--      padding: 3px 8px;--}}
{{--      border-radius: 3px;--}}
{{--      font-size: 9px;--}}
{{--      font-weight: bold;--}}
{{--    }--}}

{{--    .badge-success {--}}
{{--      background: #d4edda;--}}
{{--      color: #155724;--}}
{{--    }--}}

{{--    .badge-danger {--}}
{{--      background: #f8d7da;--}}
{{--      color: #721c24;--}}
{{--    }--}}

{{--    .badge-warning {--}}
{{--      background: #fff3cd;--}}
{{--      color: #856404;--}}
{{--    }--}}

{{--    .badge-info {--}}
{{--      background: #d1ecf1;--}}
{{--      color: #0c5460;--}}
{{--    }--}}

{{--    .footer {--}}
{{--      margin-top: 30px;--}}
{{--      padding-top: 15px;--}}
{{--      border-top: 1px solid #ddd;--}}
{{--      font-size: 9px;--}}
{{--      color: #888;--}}
{{--      text-align: center;--}}
{{--    }--}}

{{--    .attendance-status {--}}
{{--      font-size: 12px;--}}
{{--      padding: 5px 10px;--}}
{{--      background: {{ $reportData['stats']['attendance_rate'] >= 90 ? '#d4edda' : ($reportData['stats']['attendance_rate'] >= 80 ? '#fff3cd' : '#f8d7da') }};--}}
{{--      color: {{ $reportData['stats']['attendance_rate'] >= 90 ? '#155724' : ($reportData['stats']['attendance_rate'] >= 80 ? '#856404' : '#721c24') }};--}}
{{--      font-weight: bold;--}}
{{--    }--}}
{{--  </style>--}}
{{--</head>--}}
{{--<body>--}}
{{--<div class="header">--}}
{{--  <div class="school-name">{{ $school->name }}</div>--}}
{{--  <div class="report-title">Student Attendance Report</div>--}}
{{--</div>--}}

{{--<div class="student-info">--}}
{{--  <div class="student-info-left">--}}
{{--    <div class="student-name">{{ $student->first_name }} {{ $student->surname }}</div>--}}
{{--    <div class="info-row">Admission No: {{ $student->admission_no ?? 'N/A' }}</div>--}}
{{--    <div class="info-row">Class: {{ $student->class->level_name ?? '' }} - {{ $student->class->name ?? 'N/A' }}</div>--}}
{{--  </div>--}}
{{--  <div class="student-info-right">--}}
{{--    <div class="info-row">Report Period:</div>--}}
{{--    <div class="info-row"><strong>{{ Carbon::parse($dateFrom)->format('M d, Y') }}</strong></div>--}}
{{--    <div class="info-row">to</div>--}}
{{--    <div class="info-row"><strong>{{ Carbon::parse($dateTo)->format('M d, Y') }}</strong></div>--}}
{{--  </div>--}}
{{--</div>--}}

{{--<div class="summary-grid">--}}
{{--  <div class="summary-card">--}}
{{--    <div class="summary-value">{{ $reportData['stats']['total_days'] }}</div>--}}
{{--    <div class="summary-label">Total Days</div>--}}
{{--  </div>--}}
{{--  <div class="summary-card">--}}
{{--    <div class="summary-value present">{{ $reportData['stats']['present'] }}</div>--}}
{{--    <div class="summary-label">Present</div>--}}
{{--  </div>--}}
{{--  <div class="summary-card">--}}
{{--    <div class="summary-value absent">{{ $reportData['stats']['absent'] }}</div>--}}
{{--    <div class="summary-label">Absent</div>--}}
{{--  </div>--}}
{{--  <div class="summary-card">--}}
{{--    <div class="summary-value late">{{ $reportData['stats']['late'] }}</div>--}}
{{--    <div class="summary-label">Late</div>--}}
{{--  </div>--}}
{{--  <div class="summary-card">--}}
{{--    <div class="summary-value rate">{{ $reportData['stats']['attendance_rate'] }}%</div>--}}
{{--    <div class="summary-label">Attendance Rate</div>--}}
{{--  </div>--}}
{{--</div>--}}

{{--<div class="attendance-status" style="text-align: center; margin-bottom: 20px;">--}}
{{--  Attendance Status:--}}
{{--  @if($reportData['stats']['attendance_rate'] >= 90)--}}
{{--    EXCELLENT - Student maintains excellent attendance--}}
{{--  @elseif($reportData['stats']['attendance_rate'] >= 80)--}}
{{--    GOOD - Attendance is satisfactory but can be improved--}}
{{--  @elseif($reportData['stats']['attendance_rate'] >= 70)--}}
{{--    FAIR - Attendance needs improvement--}}
{{--  @else--}}
{{--    NEEDS ATTENTION - Chronic absenteeism detected--}}
{{--  @endif--}}
{{--</div>--}}

{{--@if($reportData['absence_patterns']->count() > 0)--}}
{{--  <div class="section-title">Absence Patterns</div>--}}
{{--  <p style="margin-bottom: 10px; color: #666;">Days with most recorded absences:</p>--}}
{{--  <table style="width: 50%;">--}}
{{--    <thead>--}}
{{--    <tr>--}}
{{--      <th>Day of Week</th>--}}
{{--      <th>Number of Absences</th>--}}
{{--    </tr>--}}
{{--    </thead>--}}
{{--    <tbody>--}}
{{--    @foreach($reportData['absence_patterns'] as $day => $count)--}}
{{--      <tr>--}}
{{--        <td>{{ $day }}</td>--}}
{{--        <td>{{ $count }}</td>--}}
{{--      </tr>--}}
{{--    @endforeach--}}
{{--    </tbody>--}}
{{--  </table>--}}
{{--@endif--}}

{{--<div class="section-title">Attendance History</div>--}}
{{--<table>--}}
{{--  <thead>--}}
{{--  <tr>--}}
{{--    <th style="width: 120px;">Date</th>--}}
{{--    <th style="width: 80px;">Day</th>--}}
{{--    <th style="width: 80px;">Status</th>--}}
{{--    <th>Remarks / Reason</th>--}}
{{--  </tr>--}}
{{--  </thead>--}}
{{--  <tbody>--}}
{{--  @forelse($reportData['records']->take(30) as $record)--}}
{{--    <tr>--}}
{{--      <td>{{ $record->date->format('M d, Y') }}</td>--}}
{{--      <td>{{ $record->date->format('l') }}</td>--}}
{{--      <td>--}}
{{--        @php--}}
{{--          $badgeClass = match($record->status) {--}}
{{--            'present' => 'badge-success',--}}
{{--            'absent' => 'badge-danger',--}}
{{--            'late' => 'badge-warning',--}}
{{--            'excused' => 'badge-info',--}}
{{--            default => ''--}}
{{--          };--}}
{{--        @endphp--}}
{{--        <span class="badge {{ $badgeClass }}">{{ ucfirst($record->status) }}</span>--}}
{{--      </td>--}}
{{--      <td>{{ $record->absence_reason ?? $record->remarks ?? '-' }}</td>--}}
{{--    </tr>--}}
{{--  @empty--}}
{{--    <tr>--}}
{{--      <td colspan="4" style="text-align: center; color: #888;">No attendance records found</td>--}}
{{--    </tr>--}}
{{--  @endforelse--}}
{{--  </tbody>--}}
{{--</table>--}}

{{--@if($reportData['records']->count() > 30)--}}
{{--  <p style="color: #888; font-size: 9px; text-align: center;">--}}
{{--    Showing 30 of {{ $reportData['records']->count() }} records. Full history available in the system.--}}
{{--  </p>--}}
{{--@endif--}}

{{--<div class="footer">--}}
{{--  Generated on {{ now()->format('M d, Y h:i A') }} | {{ $school->name }} - Attendance Management System--}}
{{--</div>--}}
{{--</body>--}}
{{--</html>--}}


  <!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <title>Attendance Report - {{ $student->first_name }} {{ $student->surname }}</title>
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    body {
      font-family: 'DejaVu Sans', Arial, sans-serif;
      font-size: 11px;
      line-height: 1.5;
      color: #333;
      padding: 20px;
    }

    .header {
      text-align: center;
      margin-bottom: 25px;
      padding-bottom: 15px;
      border-bottom: 2px solid #333;
    }

    .school-logo { margin-bottom: 6px; }
    .school-logo:empty { display: none; }

    .school-name {
      font-size: 20px;
      font-weight: bold;
      margin-bottom: 5px;
    }

    .report-title {
      font-size: 14px;
      color: #666;
    }

    .student-info {
      display: table;
      width: 100%;
      margin-bottom: 20px;
      background: #f8f9fa;
      padding: 15px;
    }

    .student-info-left {
      display: table-cell;
      width: 50%;
      vertical-align: top;
    }

    .student-info-right {
      display: table-cell;
      width: 50%;
      vertical-align: top;
      text-align: right;
    }

    .student-name {
      font-size: 18px;
      font-weight: bold;
      margin-bottom: 5px;
    }

    .info-row {
      margin-bottom: 3px;
      color: #666;
    }

    .summary-grid {
      display: table;
      width: 100%;
      margin-bottom: 20px;
    }

    .summary-card {
      display: table-cell;
      width: 20%;
      text-align: center;
      padding: 15px 10px;
      border: 1px solid #ddd;
    }

    .summary-value {
      font-size: 24px;
      font-weight: bold;
    }

    .summary-value.present {
      color: #28a745;
    }

    .summary-value.absent {
      color: #dc3545;
    }

    .summary-value.late {
      color: #ffc107;
    }

    .summary-value.rate {
      color: #007bff;
    }

    .summary-label {
      font-size: 10px;
      color: #666;
      text-transform: uppercase;
      margin-top: 5px;
    }

    .section-title {
      font-size: 14px;
      font-weight: bold;
      margin: 20px 0 10px 0;
      padding-bottom: 5px;
      border-bottom: 1px solid #ddd;
    }

    table {
      width: 100%;
      border-collapse: collapse;
      margin-bottom: 15px;
    }

    th, td {
      border: 1px solid #ddd;
      padding: 8px;
      text-align: left;
      font-size: 10px;
    }

    th {
      background: #f0f0f0;
      font-weight: bold;
    }

    .badge {
      display: inline-block;
      padding: 3px 8px;
      border-radius: 3px;
      font-size: 9px;
      font-weight: bold;
    }

    .badge-success {
      background: #d4edda;
      color: #155724;
    }

    .badge-danger {
      background: #f8d7da;
      color: #721c24;
    }

    .badge-warning {
      background: #fff3cd;
      color: #856404;
    }

    .badge-info {
      background: #d1ecf1;
      color: #0c5460;
    }

    .footer {
      margin-top: 30px;
      padding-top: 15px;
      border-top: 1px solid #ddd;
      font-size: 9px;
      color: #888;
      text-align: center;
    }

    .attendance-status {
      font-size: 12px;
      padding: 5px 10px;
      background: {{ $reportData['stats']['attendance_rate'] >= 90 ? '#d4edda' : ($reportData['stats']['attendance_rate'] >= 80 ? '#fff3cd' : '#f8d7da') }};
      color: {{ $reportData['stats']['attendance_rate'] >= 90 ? '#155724' : ($reportData['stats']['attendance_rate'] >= 80 ? '#856404' : '#721c24') }};
      font-weight: bold;
    }
  </style>
</head>
<body>
<div class="header">
  <div class="school-logo">@include('_partials.school-logo', ['school' => $school, 'embed' => true, 'size' => 54])</div>
  <div class="school-name">{{ $school->name }}</div>
  <div class="report-title">Student Attendance Report</div>
</div>

<div class="student-info">
  <div class="student-info-left">
    <div class="student-name">{{ $student->first_name }} {{ $student->surname }}</div>
    <div class="info-row">Admission No: {{ $student->admission_no ?? 'N/A' }}</div>
    <div class="info-row">Class: {{ $student->class->level_name ?? '' }} - {{ $student->class->name ?? 'N/A' }}</div>
  </div>
  <div class="student-info-right">
    <div class="info-row">Report Period:</div>
    <div class="info-row"><strong>{{ $dateFrom }}</strong></div>
    <div class="info-row">to</div>
    <div class="info-row"><strong>{{ $dateTo }}</strong></div>
  </div>
</div>

<div class="summary-grid">
  <div class="summary-card">
    <div class="summary-value">{{ $reportData['stats']['total_days'] }}</div>
    <div class="summary-label">Total Days</div>
  </div>
  <div class="summary-card">
    <div class="summary-value present">{{ $reportData['stats']['present'] }}</div>
    <div class="summary-label">Present</div>
  </div>
  <div class="summary-card">
    <div class="summary-value absent">{{ $reportData['stats']['absent'] }}</div>
    <div class="summary-label">Absent</div>
  </div>
  <div class="summary-card">
    <div class="summary-value late">{{ $reportData['stats']['late'] }}</div>
    <div class="summary-label">Late</div>
  </div>
  <div class="summary-card">
    <div class="summary-value rate">{{ $reportData['stats']['attendance_rate'] }}%</div>
    <div class="summary-label">Attendance Rate</div>
  </div>
</div>

<div class="attendance-status" style="text-align: center; margin-bottom: 20px;">
  Attendance Status:
  @if($reportData['stats']['attendance_rate'] >= 90)
    EXCELLENT - Student maintains excellent attendance
  @elseif($reportData['stats']['attendance_rate'] >= 80)
    GOOD - Attendance is satisfactory but can be improved
  @elseif($reportData['stats']['attendance_rate'] >= 70)
    FAIR - Attendance needs improvement
  @else
    NEEDS ATTENTION - Chronic absenteeism detected
  @endif
</div>

@if($reportData['absence_patterns']->count() > 0)
  <div class="section-title">Absence Patterns</div>
  <p style="margin-bottom: 10px; color: #666;">Days with most recorded absences:</p>
  <table style="width: 50%;">
    <thead>
    <tr>
      <th>Day of Week</th>
      <th>Number of Absences</th>
    </tr>
    </thead>
    <tbody>
    @foreach($reportData['absence_patterns'] as $day => $count)
      <tr>
        <td>{{ $day }}</td>
        <td>{{ $count }}</td>
      </tr>
    @endforeach
    </tbody>
  </table>
@endif

<div class="section-title">Attendance History</div>
<table>
  <thead>
  <tr>
    <th style="width: 120px;">Date</th>
    <th style="width: 80px;">Day</th>
    <th style="width: 80px;">Status</th>
    <th>Remarks / Reason</th>
  </tr>
  </thead>
  <tbody>
  @forelse($reportData['records']->take(30) as $record)
    <tr>
      <td>{{ $record->date->format('M d, Y') }}</td>
      <td>{{ $record->date->format('l') }}</td>
      <td>
        @php
          $badgeClass = match($record->status) {
            'present' => 'badge-success',
            'absent' => 'badge-danger',
            'late' => 'badge-warning',
            'excused' => 'badge-info',
            default => ''
          };
        @endphp
        <span class="badge {{ $badgeClass }}">{{ ucfirst($record->status) }}</span>
      </td>
      <td>{{ $record->absence_reason ?? $record->remarks ?? '-' }}</td>
    </tr>
  @empty
    <tr>
      <td colspan="4" style="text-align: center; color: #888;">No attendance records found</td>
    </tr>
  @endforelse
  </tbody>
</table>

@if($reportData['records']->count() > 30)
  <p style="color: #888; font-size: 9px; text-align: center;">
    Showing 30 of {{ $reportData['records']->count() }} records. Full history available in the system.
  </p>
@endif

<div class="footer">
  Generated on {{ now()->format('M d, Y h:i A') }} | {{ $school->name }} - Attendance Management System
</div>
</body>
</html>
