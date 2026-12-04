<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('teachers', function (Blueprint $table) {
            // Add reason tracking for deactivation/reactivation
            if (!Schema::hasColumn('teachers', 'deactivation_reason')) {
                $table->text('deactivation_reason')->nullable()->after('deactivated_at');
            }
            if (!Schema::hasColumn('teachers', 'reactivation_reason')) {
                $table->text('reactivation_reason')->nullable()->after('deactivation_reason');
            }

            // Add reactivation timestamp
            if (!Schema::hasColumn('teachers', 'reactivated_at')) {
                $table->timestamp('reactivated_at')->nullable()->after('reactivation_reason');
            }

            // Add user tracking for who performed the action
            if (!Schema::hasColumn('teachers', 'deactivated_by')) {
                $table->foreignId('deactivated_by')->nullable()->constrained('users')->onDelete('set null')->after('reactivated_at');
            }
            if (!Schema::hasColumn('teachers', 'reactivated_by')) {
                $table->foreignId('reactivated_by')->nullable()->constrained('users')->onDelete('set null')->after('deactivated_by');
            }
        });
    }

    public function down()
    {
        Schema::table('teachers', function (Blueprint $table) {
            // Drop foreign keys if they exist
            if (Schema::hasColumn('teachers', 'deactivated_by')) {
                $table->dropForeign(['deactivated_by']);
            }
            if (Schema::hasColumn('teachers', 'reactivated_by')) {
                $table->dropForeign(['reactivated_by']);
            }

            // Drop columns if they exist
            $columnsToCheck = [
                'deactivation_reason',
                'reactivation_reason',
                'reactivated_at',
                'deactivated_by',
                'reactivated_by'
            ];

            foreach ($columnsToCheck as $column) {
                if (Schema::hasColumn('teachers', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
