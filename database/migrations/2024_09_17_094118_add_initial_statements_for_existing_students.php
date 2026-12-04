<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class AddInitialStatementsForExistingStudents extends Migration
{
  public function up()
  {
    DB::table('student_statements')->insertUsing(
      ['school_id', 'student_id', 'transaction_date', 'transaction_type', 'amount', 'balance', 'narration', 'created_at', 'updated_at'],
      DB::table('students')->select(
        'school_id',
        'id as student_id',
        DB::raw('CURRENT_DATE as transaction_date'),
        DB::raw('"debit" as transaction_type'),
        'current_amount_due as amount',
        'current_amount_due as balance',
        DB::raw('"Initial due amount" as narration'),
        'created_at',
        'updated_at'
      )
    );
  }

  public function down()
  {
    DB::table('student_statements')->where('narration', 'Initial due amount')->delete();
  }
}
