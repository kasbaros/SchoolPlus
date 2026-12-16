<?php

use App\Http\Controllers\Api\MigrationController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Migration API Routes
|--------------------------------------------------------------------------
|
| These routes expose V1 data in V2-compatible format for migration.
| Rate limited to 60 requests per minute for internal use.
|
| Add this to your routes/api.php:
| require __DIR__.'/migration.php';
|
*/

Route::prefix('migration')
  ->middleware(['api.key:migration', 'throttle:migration'])
  ->name('migration.')
  ->group(function () {

    // List all schools available for migration
    Route::get('/schools', [MigrationController::class, 'schools'])
      ->name('schools');

    // List schools with students that have legacy codes
    Route::get('/schools-with-legacy-codes', [MigrationController::class, 'schoolsWithLegacyCodes'])
      ->name('schools-with-legacy-codes');

    // School-specific migration endpoints
    Route::prefix('{schoolId}')
      ->where(['schoolId' => '[0-9]+'])
      ->group(function () {

        // Migration summary with counts
        Route::get('/summary', [MigrationController::class, 'summary'])
          ->name('summary');

        // Tenant/School info with admin details
        Route::get('/tenant', [MigrationController::class, 'tenant'])
          ->name('tenant');

        // Users
        Route::get('/users', [MigrationController::class, 'users'])
          ->name('users');

        // Staff (from teachers)
        Route::get('/staff', [MigrationController::class, 'staff'])
          ->name('staff');

        // Departments
        Route::get('/departments', [MigrationController::class, 'departments'])
          ->name('departments');

        // Streams (from classes)
        Route::get('/streams', [MigrationController::class, 'streams'])
          ->name('streams');

        // Fee structures
        Route::get('/fee-structures', [MigrationController::class, 'feeStructures'])
          ->name('fee-structures');

        // Fee structure items (from fee_components)
        Route::get('/fee-structure-items', [MigrationController::class, 'feeStructureItems'])
          ->name('fee-structure-items');

        // Students
        Route::get('/students', [MigrationController::class, 'students'])
          ->name('students');

        // Roles & Permissions
        Route::get('/roles', [MigrationController::class, 'roles'])
          ->name('roles');

        Route::get('/permissions', [MigrationController::class, 'permissions'])
          ->name('permissions');

        Route::get('/role-permissions', [MigrationController::class, 'rolePermissions'])
          ->name('role-permissions');
      });
  });
