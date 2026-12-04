<?php
//namespace App\Services\reports;

namespace App\Services\reports;

use App\Exceptions\Reports\ReportDataException;
use App\Exceptions\Reports\ReportException;
use App\Exceptions\Reports\ReportGenerationException;
use App\Models\Report;
use Exception;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use JsonException;

abstract class ReportService
{
  protected int $cacheTTL = 3600;


  public function getCachedOrGenerate(Report $report): array
  {
    try {
      return Cache::remember($this->cacheKey($report), $this->cacheTTL, function () use ($report) {
        $data = $this->generate($report->filters, $report->include_charts ?? false);

        if ($report->export_format) {
          try {
            $report->update([
              'file_path' => $this->storeReport($data, $report->export_format),
              'status' => 'generated',
              'generated_at' => now(),
            ]);
          } catch (Exception $e) {
            Log::warning('Failed to store report file', [
              'report_id' => $report->id,
              'format' => $report->export_format,
              'error' => $e->getMessage()
            ]);
          }
        }

        return $data;
      });
    } catch (ReportException $e) {
      Log::error('Report generation failed', [
        'report_id' => $report->id,
        'service' => static::class,
        'error' => $e->getMessage(),
        'context' => $e->getContext()
      ]);
      throw $e;
    } catch (Exception $e) {
      Log::error('Unexpected error during report generation', [
        'report_id' => $report->id,
        'service' => static::class,
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
      ]);
      throw ReportGenerationException::forType('unknown', $report->filters ?? [], $e);
    }
  }


  public function cacheKey(Report $report): string
  {
    try {
      return "report_{$report->id}_" . md5(json_encode($report->filters, JSON_THROW_ON_ERROR));
    } catch (JsonException $e) {
      Log::warning('Failed to generate cache key, using fallback', [
        'report_id' => $report->id,
        'error' => $e->getMessage()
      ]);
      return "report_{$report->id}_" . md5(serialize($report->filters));
    }
  }


  abstract public function generate(array $filters, bool $includeCharts = false): array;


  public function storeReport(array $data, string $format = null): string
  {
    try {
      $fileName = 'reports/' . uniqid('', true) . '.' . ($format ?? 'json');

      $content = match ($format) {
        'json' => json_encode($data, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT),
        'csv' => $this->convertToCSV($data),
        default => json_encode($data, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT)
      };

      Storage::disk('public')->put($fileName, $content);

      Log::info('Report file stored successfully', [
        'file_name' => $fileName,
        'format' => $format,
        'size' => strlen($content)
      ]);

      return $fileName;
    } catch (Exception $e) {
      Log::error('Failed to store report file', [
        'format' => $format,
        'error' => $e->getMessage()
      ]);
      throw new ReportException('Failed to store report file: ' . $e->getMessage(), 500, $e);
    }
  }


  private function convertToCSV(array $data): string
  {
    try {
      if (empty($data['data'])) {
        return 'No data available';
      }

      $output = fopen('php://temp', 'r+');

      $firstRow = reset($data['data']);
      if ($firstRow) {
        fputcsv($output, array_keys($firstRow));

        foreach ($data['data'] as $row) {
          fputcsv($output, $row);
        }
      }

      rewind($output);
      $csv = stream_get_contents($output);
      fclose($output);

      return $csv;
    } catch (Exception $e) {
      Log::warning('CSV conversion failed, returning JSON', ['error' => $e->getMessage()]);
      return json_encode($data);
    }
  }


  abstract protected function generateDetailedData(array $aggregatedData): array;


  protected function generateCharts($data): array
  {
    try {
      return [];
    } catch (Exception $e) {
      Log::warning('Chart generation failed, returning empty charts', [
        'service' => static::class,
        'error' => $e->getMessage()
      ]);
      return [];
    }
  }


  protected function validateFilters(array $filters): void
  {
    if (empty($filters)) {
      Log::info('No filters provided for report generation', ['service' => static::class]);
    }
  }


  protected function validateReportData(array $data): void
  {
    $requiredKeys = ['title', 'filters', 'data', 'detailed_data', 'summary', 'charts'];

    foreach ($requiredKeys as $key) {
      if (!array_key_exists($key, $data)) {
        throw ReportDataException::invalidDataStructure(
          "Report data must contain: " . implode(', ', $requiredKeys),
          $data
        );
      }
    }
  }


  protected function safeExecute(callable $operation, string $operationName, $fallbackValue = null)
  {
    try {
      return $operation();
    } catch (Exception $e) {
      Log::warning("Operation '{$operationName}' failed, using fallback", [
        'service' => static::class,
        'error' => $e->getMessage(),
        'fallback_value' => $fallbackValue
      ]);
      return $fallbackValue;
    }
  }


  protected function calculateRiskLevel(float $current, float $target): string
  {
    try {
      if ($target <= 0) return 'low';

      $ratio = $current / $target;

      if ($ratio >= 0.8) return 'low';
      if ($ratio >= 0.5) return 'medium';
      return 'high';
    } catch (Exception $e) {
      Log::warning('Risk level calculation failed, returning default', [
        'current' => $current,
        'target' => $target,
        'error' => $e->getMessage()
      ]);
      return 'medium';
    }
  }


  protected function calculatePerformanceLevel(float $score): string
  {
    try {
      if ($score >= 80) return 'high';
      if ($score >= 50) return 'medium';
      return 'low';
    } catch (Exception $e) {
      Log::warning('Performance level calculation failed, returning default', [
        'score' => $score,
        'error' => $e->getMessage()
      ]);
      return 'medium';
    }
  }
}
