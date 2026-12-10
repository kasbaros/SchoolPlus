<?php

use App\Services\accounting\ChartOfAccountsService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Sponsor funds in the ledger: journal lines can name the sponsor whose money
 * they move, and schools that already have a chart get the new
 * "2150 Sponsor funds held" account (the installer only adds what is missing).
 */
return new class extends Migration {
  public function up(): void
  {
    Schema::table('journal_lines', function (Blueprint $table) {
      $table->foreignId('sponsor_id')->nullable()->after('student_id')
        ->constrained('financial_aid_sponsors')->nullOnDelete();
      $table->index(['account_id', 'sponsor_id']);
    });

    $service = app(ChartOfAccountsService::class);
    foreach (DB::table('accounts')->distinct()->pluck('school_id') as $schoolId) {
      $service->installDefaults((int) $schoolId, null);
    }
  }

  public function down(): void
  {
    Schema::table('journal_lines', function (Blueprint $table) {
      $table->dropIndex(['account_id', 'sponsor_id']);
      $table->dropConstrainedForeignId('sponsor_id');
    });
  }
};
