<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('students', function (Blueprint $table) {
            // Add timestamp tracking for deactivation/reactivation
            $table->timestamp('deactivated_at')->nullable()->after('deactivation_reason');
            $table->timestamp('reactivated_at')->nullable()->after('reactivation_reason');

            // Add user tracking for who performed the action
            $table->foreignId('deactivated_by')->nullable()->constrained('users')->onDelete('set null')->after('deactivated_at');
            $table->foreignId('reactivated_by')->nullable()->constrained('users')->onDelete('set null')->after('reactivated_at');
        });
    }

    public function down()
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropForeign(['deactivated_by']);
            $table->dropForeign(['reactivated_by']);
            $table->dropColumn(['deactivated_at', 'reactivated_at', 'deactivated_by', 'reactivated_by']);
        });
    }
};
