<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddIsActiveColumnToSchoolsTable extends Migration
{
  public function up()
  {
    Schema::table('schools', function (Blueprint $table) {
      $table->boolean('is_active')->default(true)->after('type');
    });

    $this->updateExistingSchools();
  }

  private function updateExistingSchools(): void
  {
    $inactivityThreshold = now()->subMonths(6);

    $inactiveSchoolIds = DB::table('schools as s')
      ->select('s.id')
      ->whereNotExists(function ($query) use ($inactivityThreshold) {
        $query->select(DB::raw(1))
          ->from('fees')
          ->whereColumn('fees.school_id', 's.id')
          ->where('fees.payment_date', '>=', $inactivityThreshold);
      })
      ->whereNotExists(function ($query) {
        $query->select(DB::raw(1))
          ->from('terms')
          ->whereColumn('terms.school_id', 's.id')
          ->where('terms.end_date', '>=', now());
      })
      ->pluck('id');

    if ($inactiveSchoolIds->isNotEmpty()) {
      DB::table('schools')
        ->whereIn('id', $inactiveSchoolIds)
        ->update(['is_active' => false]);
    }

  }

  public function down()
  {
    Schema::table('schools', function (Blueprint $table) {
      $table->dropColumn('is_active');
    });
  }
}
