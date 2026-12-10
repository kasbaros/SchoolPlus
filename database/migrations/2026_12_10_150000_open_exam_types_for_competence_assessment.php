<?php

use App\Services\exams\AssessmentRules;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Exam types become a plain string so the competence-based O-level kinds
 * (activity of integration, project work, end-of-term assessment) fit, and
 * future curriculum changes don't need another enum change. O-level exams
 * on kinds the level no longer uses (BOT, mid-term, EOT...) move to their
 * replacements.
 */
return new class extends Migration {
  public function up(): void
  {
    DB::statement("ALTER TABLE exams MODIFY type VARCHAR(30) NOT NULL");

    foreach (AssessmentRules::REPLACED['o_level'] as $old => $new) {
      DB::table('exams')
        ->where('education_level', 'o_level')
        ->where('type', $old)
        ->update(['type' => $new, 'updated_at' => now()]);
    }
  }

  public function down(): void
  {
    DB::table('exams')->whereIn('type', ['activity_of_integration', 'project_work'])->update(['type' => 'assessment']);
    DB::table('exams')->where('type', 'term_assessment')->update(['type' => 'eot']);

    DB::statement("ALTER TABLE exams MODIFY type ENUM('bot','mid_term','eot','mock','ple','uce','uace','assessment','other') NOT NULL");
  }
};
