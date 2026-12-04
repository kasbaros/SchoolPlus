<!-- resources/views/logs/term-jobs.blade.php -->
<!DOCTYPE html>
<html>
<head>
  <title>Log Viewer</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
  <style>
    body {
      font-family: system-ui, -apple-system, sans-serif;
      margin: 0;
      padding: 20px;
      background: #f5f5f5;
    }

    .container {
      max-width: 1200px;
      margin: 0 auto;
    }

    .logs-list {
      background: white;
      padding: 20px;
      border-radius: 8px;
      margin-bottom: 20px;
      box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
    }

    .log-item {
      padding: 10px;
      cursor: pointer;
      border-bottom: 1px solid #eee;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }

    .log-item:hover {
      background: #f8f8f8;
    }

    .log-content {
      background: white;
      padding: 20px;
      border-radius: 8px;
      display: none;
      box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
    }

    pre {
      margin: 0;
      white-space: pre-wrap;
      word-wrap: break-word;
      font-family: monospace;
      font-size: 14px;
      line-height: 1.5;
    }

    .error {
      color: #dc3545;
    }

    .warning {
      color: #ffc107;
    }

    .info {
      color: #17a2b8;
    }

    .date {
      color: #666;
    }

    .size {
      color: #888;
      font-size: 0.9em;
    }
  </style>
</head>
<body>
<div class="container">
  <h1>Log Viewer</h1>

  <div class="logs-list">
    @foreach($logs as $log)
      <div class="log-item" data-filename="{{ $log['filename'] }}">
        <div>
          <span class="date">{{ $log['date'] }}</span>
        </div>
        <span class="size">{{ number_format($log['size'] / 1024, 2) }} KB</span>
      </div>
    @endforeach
  </div>

  <div class="log-content">
    <pre id="log-display"></pre>
  </div>
</div>

<script>
  $(function () {
    const display = document.getElementById('log-display');
    const levels = /\b(ERROR|WARNING|INFO)\b/g;

    // Build the highlighted log with text nodes only; log lines are never parsed as HTML.
    function render(text, truncated) {
      display.replaceChildren();
      if (truncated) {
        const note = document.createElement('div');
        note.className = 'date';
        note.textContent = 'Showing the last 512 KB of this file.';
        display.appendChild(note);
      }
      let last = 0;
      for (const m of text.matchAll(levels)) {
        display.appendChild(document.createTextNode(text.slice(last, m.index)));
        const span = document.createElement('span');
        span.className = m[1].toLowerCase();
        span.textContent = m[1];
        display.appendChild(span);
        last = m.index + m[0].length;
      }
      display.appendChild(document.createTextNode(text.slice(last)));
    }

    $('.log-item').on('click', function () {
      const filename = String($(this).data('filename'));
      $.get('/logs/show', { filename: filename }, function (response) {
        render(response.content || '', !!response.truncated);
        $('.log-content').slideDown();
      }).fail(function () {
        render('Could not load ' + filename + '.', false);
        $('.log-content').slideDown();
      });
    });
  });
</script>
</body>
</html>
