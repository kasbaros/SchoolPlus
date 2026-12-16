<?php

use App\Http\Controllers\Api\DashboardWidgetsController;
use App\Http\Controllers\Api\StudentController;
use App\Http\Controllers\others\FeesController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
  return $request->user();
});

// Outside callers (the MSACCO bank). They must send the partner key in X-Api-Key
// once PARTNER_API_KEY is set; see App\Http\Middleware\RequireApiKey.
Route::middleware(['api.key:partner', 'throttle:120,1'])->group(function () {
  // Important: prevent collision with `/api/students/search` defined in web.php
  // by ensuring the `{code}` wildcard does NOT match the literal string `search`.
  Route::get('/students/{code}', [StudentController::class, 'show'])
    // Do not match known subpaths that are handled explicitly in web.php
    // e.g., /api/students/search, /api/students/bulk-contact-list
    ->where('code', '^(?!(search|bulk-contact-list)$).*');
  Route::post('/students/update-payment', [StudentController::class, 'updatePayment']);

  // school search routes for external platform linking
  Route::get('/schools', [StudentController::class, 'searchSchools']);
});

// Signed-in staff only: recording a payment and the payments feed. Both used to be
// open to anyone; the feed now only ever shows the signed-in user's own school.
Route::middleware(['web', 'auth'])->group(function () {
  Route::post('/fees', [FeesController::class, 'store']);
  Route::get('/fees/recent-payments/{schoolId?}/{limit?}', [App\Http\Controllers\Api\StudentController::class, 'getRecentPayments'])
    ->name('api.fees.recent-payments');
});

// Dashboard widgets API routes (authenticated via web middleware)
Route::middleware(['web', 'auth'])->prefix('fees')->group(function () {
  Route::get('/recent-payments', [DashboardWidgetsController::class, 'recentPayments']);
  Route::get('/payment-methods', [DashboardWidgetsController::class, 'paymentMethodsBreakdown']);
  Route::get('/collection-trend', [DashboardWidgetsController::class, 'collectionTrend']);
  Route::get('/term-comparison', [DashboardWidgetsController::class, 'termComparison']);
  Route::get('/discount-impact', [DashboardWidgetsController::class, 'discountImpact']);
});

require __DIR__ . '/migration.php';
