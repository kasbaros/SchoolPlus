<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class ImproveFeesTable extends Migration
{
  public function up()
  {
    Schema::table('fees', function (Blueprint $table) {
      $table->decimal('amount_due', 15, 2)->change();
      $table->decimal('excess_amount', 15, 2)->default(0.00)->change();

      $table->index('school_id');
      $table->index('student_id');
      $table->index('payment_date');

      DB::statement('ALTER TABLE fees ADD CONSTRAINT check_amount_due CHECK (amount_due >= 0)');
      DB::statement('ALTER TABLE fees ADD CONSTRAINT check_excess_amount CHECK (excess_amount >= 0)');
    });
  }

  public function down()
  {
    Schema::table('fees', function (Blueprint $table) {
      $table->dropIndex(['school_id']);
      $table->dropIndex(['student_id']);
      $table->dropIndex(['payment_date']);

      DB::statement('ALTER TABLE fees DROP CONSTRAINT check_amount_due');
      DB::statement('ALTER TABLE fees DROP CONSTRAINT check_excess_amount');
    });
  }
}
