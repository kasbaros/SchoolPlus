@php
  // Flash bridge: turns session flashes and validation errors into SP notify toasts.
  $spList = function ($v) {
      if ($v === null || $v === '' || $v === false) return [];
      if (is_array($v)) return array_values(array_filter(array_map(fn ($x) => is_scalar($x) ? (string) $x : null, $v)));
      return is_scalar($v) ? [(string) $v] : [];
  };

  $spFlash = [
      'success' => $spList(session('success')),
      'error'   => $spList(session('error')),
      'warning' => array_merge($spList(session('warning')), $spList(session('unverified'))),
      'info'    => array_merge($spList(session('info')), $spList(session('status')), $spList(session('notification'))),
      'errors'  => isset($errors) ? $errors->all() : [],
      'bulk'    => [],
  ];

  // Structured bulk result: ['title','done','failed','skipped','noun','message','rows' => [string|['name','reason']]]
  if (is_array(session('bulk_result'))) {
      $spFlash['bulk'][] = session('bulk_result');
  }

  // Bulk fee adjustments: success message + failed_students list become one bulk summary.
  if (is_array(session('failed_students')) && count(session('failed_students'))) {
      $rows = array_map(function ($f) {
          if (is_array($f)) {
              return ['name' => $f['name'] ?? ('Student #' . ($f['student_id'] ?? '?')), 'reason' => (string) ($f['error'] ?? 'Failed')];
          }
          return (string) $f;
      }, session('failed_students'));
      $msg = $spFlash['success'][0] ?? '';
      preg_match('/(\d+)/', $msg, $m);
      $spFlash['bulk'][] = [
          'title' => 'Fee adjustments', 'noun' => 'student',
          'done' => isset($m[1]) ? (int) $m[1] : 0, 'rows' => $rows,
      ];
      $spFlash['success'] = [];
  }

  // A field error list already explains a generic "error" flash; avoid two red toasts saying the same.
  $spFlash = array_filter($spFlash, fn ($v) => !empty($v));
@endphp
@if (!empty($spFlash))
<script>window.__spFlash = @json($spFlash);</script>
@endif
