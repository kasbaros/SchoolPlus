<?php

namespace App\Exceptions\Reports;

class ReportDataException extends ReportException
{
  public static function noDataFound(array $filters = []): self
  {
    return new self(
      "No data found for the specified filters",
      404,
      null,
      ['filters' => $filters]
    );
  }

  public static function invalidDataStructure(string $expectedStructure, $actualData = null): self
  {
    return new self(
      "Invalid data structure. Expected: {$expectedStructure}",
      500,
      null,
      ['expected' => $expectedStructure, 'actual_type' => gettype($actualData)]
    );
  }

  public static function corruptedData(string $reason, array $context = []): self
  {
    return new self(
      "Data corruption detected: {$reason}",
      500,
      null,
      $context
    );
  }
}
