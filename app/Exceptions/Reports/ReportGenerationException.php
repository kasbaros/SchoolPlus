<?php

namespace App\Exceptions\Reports;

use Exception;

class ReportGenerationException extends ReportException
{
  public static function forType(string $type, array $filters = [], ?Exception $previous = null): self
  {
    return new self(
      "Failed to generate {$type} report",
      500,
      $previous,
      ['report_type' => $type, 'filters' => $filters]
    );
  }

  public static function invalidReportType(string $type): self
  {
    return new self(
      "Invalid report type: {$type}",
      400,
      null,
      ['report_type' => $type, 'valid_types' => ['fees', 'attendance', 'performance']]
    );
  }

  public static function missingRequiredFilters(array $missingFilters): self
  {
    return new self(
      "Missing required filters: " . implode(', ', $missingFilters),
      400,
      null,
      ['missing_filters' => $missingFilters]
    );
  }
}
