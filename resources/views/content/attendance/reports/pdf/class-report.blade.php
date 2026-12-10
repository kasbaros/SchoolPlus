@php use Carbon\Carbon; @endphp
  <!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <title>Attendance Report - {{ $class->name }}</title>
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    body {
      font-family: 'DejaVu Sans', Arial, sans-serif;
      font-size: 10px;
      line-height: 1.4;
      color: #333;
    }

    .header {
      text-align: center;
      margin-bottom: 20px;
      padding-bottom: 15px;
      border-bottom: 2px solid #333;
    }

    .school-logo { margin-bottom: 6px; }
    .school-logo:empty { display: none; }

    .school-name {
      font-size: 18px;
      font-weight: bold;
      margin-bottom: 5px;
    }

    .report-title {
      font-size: 14px;
      color: #666;
      margin-bottom: 5px;
    }

    .report-info {
      font-size: 11px;
      color: #888;
    }

    .summary-box {
      display: table;
      width: 100%;
      margin-bottom: 15px;
      background: #f8f9fa;
      padding: 10px;
    }

    .summary-item {
      display: table-cell;
      text-align: center;
      padding: 5px;
    }

    .summary-value {
      font-size: 16px;
      font-weight: bold;
      color: #333;
    }

    .summary-label {
      font-size: 9px;
      color: #666;
      text-transform: uppercase;
    }

    table {
      width: 100%;
      border-collapse: collapse;
      margin-bottom: 15px;
    }

    th, td {
      border: 1px solid #ddd;
      padding: 5px 4px;
      text-align: center;
      font-size: 9px;
    }

    th {
      background: #f0f0f0;
      font-weight: bold;
    }

    .student-name {
      text-align: left;
      font-size: 9px;
    }

    .status-p {
      background: #d4edda;
      color: #155724;
    }

    .status-a {
      background: #f8d7da;
      color: #721c24;
    }

    .status-l {
      background: #fff3cd;
      color: #856404;
    }

    .status-e {
      background: #d1ecf1;
      color: #0c5460;
    }

    .rate-good {
      color: #28a745;
      font-weight: bold;
    }

    .rate-fair {
      color: #ffc107;
      font-weight: bold;
    }

    .rate-poor {
      color: #dc3545;
      font-weight: bold;
    }

    .legend {
      margin-top: 15px;
      font-size: 9px;
    }

    .legend span {
      display: inline-block;
      padding: 2px 8px;
      margin-right: 10px;
    }

    .footer {
      margin-top: 20px;
      padding-top: 10px;
      border-top: 1px solid #ddd;
      font-size: 8px;
      color: #888;
      text-align: center;
    }
  </style>
</head>
<body>
<div class="header">
  <div class="school-logo">@include('_partials.school-logo', ['school' => $school, 'embed' => true, 'size' => 54])</div>
  <div class="school-name">{{ $school->name }}</div>
  <div class="report-title">Class Attendance Register</div>
  <div class="report-info">
    {{ $class->level_name }} - {{ $class->name }} |
    {{ Carbon::parse($dateFrom)->format('M d, Y') }} to {{ Carbon::parse($dateTo)->format('M d, Y') }}
  </div>
</div>

<div class="summary-box">
  <div class="summary-item">
    <div class="summary-value">{{ $reportData['summary']['total_students'] }}</div>
    <div class="summary-label">Total Students</div>
  </div>
  <div class="summary-item">
    <div class="summary-value">{{ $reportData['summary']['total_school_days'] }}</div>
    <div class="summary-label">School Days</div>
  </div>
  <div class="summary-item">
    <div class="summary-value">{{ $reportData['summary']['avg_attendance_rate'] }}%</div>
    <div class="summary-label">Avg Attendance</div>
  </div>
  <div class="summary-item">
    <div class="summary-value">{{ $reportData['summary']['perfect_attendance'] }}</div>
    <div class="summary-label">Perfect Attendance</div>
  </div>
  <div class="summary-item">
    <div class="summary-value">{{ $reportData['summary']['chronic_absence'] }}</div>
    <div class="summary-label">Chronic Absence (&lt;80%)</div>
  </div>
</div>

<table>
  <thead>
  <tr>
    <th style="width: 25px;">#</th>
    <th style="width: 120px; text-align: left;">Student Name</th>
    <th style="width: 60px;">Adm No</th>
    @foreach($reportData['dates'] as $date)
      <th style="width: 22px;">{{ $date->format('d') }}</th>
    @endforeach
    <th style="width: 25px;">P</th>
    <th style="width: 25px;">A</th>
    <th style="width: 25px;">L</th>
    <th style="width: 35px;">%</th>
  </tr>
  </thead>
  <tbody>
  @foreach($reportData['students'] as $index => $data)
    <tr>
      <td>{{ $index + 1 }}</td>
      <td class="student-name">{{ $data['student']->first_name }} {{ $data['student']->surname }}</td>
      <td>{{ $data['student']->admission_no ?? '-' }}</td>
      @foreach($reportData['dates'] as $date)
        @php
          $status = $data['attendance'][$date->format('Y-m-d')] ?? null;
          $display = match($status) {
            'present' => 'P',
            'absent' => 'A',
            'late' => 'L',
            'excused' => 'E',
            default => '-'
          };
          $statusClass = match($status) {
            'present' => 'status-p',
            'absent' => 'status-a',
            'late' => 'status-l',
            'excused' => 'status-e',
            default => ''
          };
        @endphp
        <td class="{{ $statusClass }}">{{ $display }}</td>
      @endforeach
      <td>{{ $data['stats']['present'] }}</td>
      <td>{{ $data['stats']['absent'] }}</td>
      <td>{{ $data['stats']['late'] }}</td>
      <td
        class="{{ $data['stats']['rate'] >= 90 ? 'rate-good' : ($data['stats']['rate'] >= 80 ? 'rate-fair' : 'rate-poor') }}">
        {{ $data['stats']['rate'] }}%
      </td>
    </tr>
  @endforeach
  </tbody>
</table>

<div class="legend">
  <strong>Legend:</strong>
  <span class="status-p">P = Present</span>
  <span class="status-a">A = Absent</span>
  <span class="status-l">L = Late</span>
  <span class="status-e">E = Excused</span>
</div>

<div class="footer">
  Generated on {{ now()->format('M d, Y h:i A') }} | {{ $school->name }} - Attendance Management System
</div>
</body>
</html>
