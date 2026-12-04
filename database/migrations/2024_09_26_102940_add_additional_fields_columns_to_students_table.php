<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddAdditionalFieldsColumnsToStudentsTable extends Migration
{


  public function up()
  {
    Schema::table('students', function (Blueprint $table) {
      $table->string('gender', 10)->nullable()->after('other_names');
      $table->date('date_of_birth')->nullable()->after('gender');
      $table->string('nationality')->nullable()->after('date_of_birth');
      $table->string('religion')->nullable()->after('nationality');
      $table->string('district')->nullable()->after('religion');
      $table->string('section')->nullable()->after('district');
      $table->string('house')->nullable()->after('section');
      $table->string('NIN')->nullable()->after('house');
      $table->string('LIN')->nullable()->after('NIN');
      $table->string('parent_guardian')->nullable()->after('LIN');
      $table->string('parent_guardian_contact')->nullable()->after('parent_guardian');
      $table->decimal('fees_balance', 10, 2)->nullable()->after('current_amount_due');
      $table->string('new_continuing', 50)->nullable()->after('fees_balance');
    });
  }



  public function down()
  {
    Schema::table('students', function (Blueprint $table) {
      $table->dropColumn([
        'gender',
        'date_of_birth',
        'nationality',
        'religion',
        'district',
        'section',
        'house',
        'NIN',
        'LIN',
        'parent_guardian',
        'parent_guardian_contact',
        'fees_balance',
        'new_continuing'
      ]);
    });
  }
}
