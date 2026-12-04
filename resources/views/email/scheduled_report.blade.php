<p>Hello,</p>
<p>Your scheduled {{ Str::title(str_replace('-', ' ', $report->type)) }} report has been generated.</p>
<p>Please find the report attached as a PDF.</p>
<p>Filters used: {{ json_encode($report->filters) }}</p>
<p>Generated at: {{ $report->generated_at->format('Y-m-d H:i') }}</p>
