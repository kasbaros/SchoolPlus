<?php

namespace App\Console\Commands;

use App\Models\Exam;
use App\Models\Result;
use App\Models\ResultSummary;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Re-grade stored marks with the current grading rules (marks are graded on
 * their share of what the exam is out of), then rebuild subject positions and
 * the results summaries. Use --dry-run to see what would change first.
 */
class RegradeResults extends Command
{
  protected $signature = 'results:regrade
    {--school= : Only this school}
    {--exam= : Only this exam}
    {--dry-run : Show what would change without saving}';

  protected $description = 'Re-grade stored exam marks and rebuild positions and summaries';

  public function handle(): int
  {
    $exams = Exam::withoutGlobalScopes()
      ->when($this->option('school'), fn($q, $s) => $q->where('school_id', $s))
      ->when($this->option('exam'), fn($q, $e) => $q->whereKey($e))
      ->get();
    if ($exams->isEmpty()) {
      $this->warn('No exams match.');
      return self::SUCCESS;
    }

    $dry = (bool) $this->option('dry-run');
    $rows = [];
    DB::beginTransaction();
    try {
      foreach ($exams as $exam) {
        $changed = $same = $papers = 0;
        $examples = [];
        $results = Result::withoutGlobalScopes()->where('exam_id', $exam->id)->whereNotNull('score')->get();
        foreach ($results as $r) {
          // Paper-by-paper A-level subjects are graded from their papers by the UNEB rules.
          if (Result::paperMode((int) $exam->id, (int) $r->subject_id)) {
            $papers++;
            continue;
          }
          $r->setRelation('exam', $exam);
          $before = [$r->grade, $r->points];
          $r->calculateGrade();
          if ([$r->grade, $r->points] !== $before) {
            $changed++;
            if (count($examples) < 3) {
              $examples[] = rtrim(rtrim(number_format((float) $r->score, 2), '0'), '.') . '/' . rtrim(rtrim(number_format((float) $exam->max_score, 2), '0'), '.')
                . ': ' . ($before[0] ?? '–') . ' → ' . $r->grade;
            }
            $r->saveQuietly();
          } else {
            $same++;
          }
        }

        $classes = $results->pluck('class_id')->unique()->filter();
        foreach ($classes as $classId) {
          Result::calculateAllSubjectRankings((int) $exam->id, (int) $classId);
          ResultSummary::calculateForClass((int) $exam->id, (int) $classId, (int) $exam->school_id);
        }

        $rows[] = [$exam->id, $exam->name, $exam->school_id, $changed, $same, $papers, implode('; ', $examples) ?: '–'];
      }

      $dry ? DB::rollBack() : DB::commit();
    } catch (\Throwable $e) {
      DB::rollBack();
      $this->error('Stopped, nothing saved: ' . $e->getMessage());
      return self::FAILURE;
    }

    $this->table(['Exam', 'Name', 'School', 'Grades changed', 'Unchanged', 'Paper subjects', 'Examples'], $rows);
    $this->line($dry ? 'Dry run: nothing was saved.' : 'Saved. Positions and summaries rebuilt for every class with marks.');

    return self::SUCCESS;
  }
}
