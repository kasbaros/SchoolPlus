<?php


use App\Http\Controllers\academic\AcademicYearController;
use App\Http\Controllers\Admin\MaintenanceController;
use App\Http\Controllers\AI\AnthropicAIController;
use App\Http\Controllers\Api\StudentSearchController;
use App\Http\Controllers\authentications\{AdminSetupController,
  EmailTwoFactorController,
  ForgotPasswordBasic,
  LoginBasic,
  LogResourceViewerController,
  QrTwoFactorController,
  RegisterBasic,
  RegistrationController,
  ResetPasswordController,
  TwoFactorController,
  UserProfileController};
use App\Http\Controllers\dashboard\AnalyticsController;
use App\Http\Controllers\monitoring\CommandCenterController;
use App\Http\Controllers\monitoring\DashboardController;
use App\Http\Controllers\others\{AttendanceController,
  BulkFeeAdjustmentController,
  BulkFeePaymentController,
  BulkStudentsController,
  ClassController,
  DemotionController,
  DepartmentController,
  FeesAdjustmentController,
  FeesController,
  FeesStructureController,
  FeesStructureSyncController,
  FinancialAidController,
  InterventionController,
  PaymentController,
  StudentController,
  StudentStatementController,
  StudentStatisticsController,
  TeacherController,
  TermController,
  ReonboardingController};
use App\Http\Controllers\others\{AttendancePlanController,
  AttendanceReportController,
  ExamController,
  GradingScaleController,
  NotificationController,
  TermReportCardController,
  ReportController,
  ResultController,
  ProjectController,
  UnebCaController,
  SubjectCombinationController,
  StudentSubjectController,
  SubjectController};
use App\Http\Controllers\promotions\PromotionController;
use App\Http\Controllers\others\StreamMoveController;
use App\Http\Controllers\others\SubjectTeacherController;
use App\Http\Controllers\others\DutyController;
use App\Http\Controllers\roles\SecurityOfficerController;
use App\Http\Controllers\roles_and_permissions\{PermissionController, RolesController};
use App\Http\Controllers\search\SearchController;
use App\Http\Controllers\settings\BrandingController;
use App\Http\Controllers\receipts\ReceiptController;
use App\Http\Controllers\users\{AccountSetupController, UserController};
use App\Http\Middleware\BlockDeveloperFromSchoolRoutes;
use App\Http\Middleware\DeveloperAccess;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// ==================================================================
// ROOT & PUBLIC ROUTES
// ==================================================================
Route::get('/', fn() => redirect('/partials/school-partials'));

// ==================================================================
// AUTHENTICATION ROUTES (Public)
// ==================================================================
Route::prefix('auth')->group(function () {
  Route::get('/login-basic', [LoginBasic::class, 'index'])->name('auth-login-basic');
  Route::post('/login-basic', [LoginBasic::class, 'login']);
  Route::get('/register-basic', [RegisterBasic::class, 'index'])->name('auth-register-basic');
  Route::post('/register-basic', [RegisterBasic::class, 'register']);
  Route::get('/forgot-password-basic', [ForgotPasswordBasic::class, 'index'])->name('auth-reset-password-basic');
  Route::post('/password/email', [ForgotPasswordBasic::class, 'sendResetLinkEmail'])->name('password.email');

  // 2FA Login Challenges (password step passed; 2fa_passed still false)
  Route::middleware('auth')->group(function () {
    Route::get('/2fa/select', [TwoFactorController::class, 'select'])->name('2fa.select');
    Route::post('/2fa/select', [TwoFactorController::class, 'choose'])->name('2fa.choose');
    Route::get('/2fa/show', [TwoFactorController::class, 'show'])->name('2fa.show');
    Route::get('/2fa/email-challenge', [TwoFactorController::class, 'email_challenge'])->name('2fa.email');
    Route::post('/2fa/email-challenge', [TwoFactorController::class, 'email_challenge']);
    Route::post('/2fa/verify', [TwoFactorController::class, 'verify'])->name('2fa.verify');
    Route::post('2fa/email/send', [EmailTwoFactorController::class, 'sendCode'])->name('2fa.email.send');
    Route::post('2fa/email/verify', [EmailTwoFactorController::class, 'verifyEmailLoginCode'])->name('2fa.email.verify');
    Route::post('2fa/email/resend', [EmailTwoFactorController::class, 'resend'])->name('2fa.email.resend');
    Route::get('2fa/email/entry', fn() => view('content.authentications.auth-email-2fa-login'))->name('2fa.email.entry');
  });
});

Route::get('reset-password/{token}', [ResetPasswordController::class, 'showResetForm'])->name('password.reset');
Route::post('reset-password', [ResetPasswordController::class, 'reset'])->name('password.update');
Route::post('/logout', [LoginBasic::class, 'logout'])->name('logout');

// ==================================================================
// EMAIL VERIFICATION (Authenticated)
// ==================================================================
Route::get('/email/verify', fn() => view('auth.verify-email'))->middleware('auth')->name('verification.notice');
Route::get('/email/verify/{id}/{hash}', function (Request $request, $id) {
  $user = User::findOrFail($id);
  if (!hash_equals((string)$request->route('hash'), sha1($user->getEmailForVerification()))) {
    return redirect('/login')->with('error', 'Invalid verification link.');
  }
  if ($user->hasVerifiedEmail()) {
    return redirect('/login')->with('warning', 'Email already verified. Please login.');
  }
  if ($user->markEmailAsVerified()) {
    event(new Verified($user));
  }
  Auth::login($user);
  return redirect('/partials/school-partials')->with('verified', 'Your email has been verified!');
})->middleware('signed')->name('verification.verify');

Route::post('/email/verification-notification', function (Request $request) {
  if ($request->user()) {
    $request->user()->sendEmailVerificationNotification();
    return back()->with('status', 'Verification link sent! Please check your email.');
  }
  return redirect()->route('auth-login-basic')->with('error', 'You must be logged in to resend the verification link.');
})->middleware(['auth', 'throttle:6,1'])->name('verification.send');

// ==================================================================
// REGISTRATION & INVITATIONS (Public)
// ==================================================================
Route::get('register/{token}', [RegistrationController::class, 'showRegistrationForm'])->name('register-form');
Route::post('register', [RegistrationController::class, 'register'])->name('register');
// New staff choose their password from the emailed set-up link (token stored hashed in invitations).
Route::get('/account/setup/{token}', [AccountSetupController::class, 'show'])->middleware('throttle:30,1')->name('account.setup');
Route::post('/account/setup/{token}', [AccountSetupController::class, 'store'])->middleware('throttle:10,1')->name('account.setup.store');
// Links from the retired invitation emails now land on the "link no longer works" page.
Route::get('/invitation/{token}', [AccountSetupController::class, 'show'])->middleware('throttle:30,1')->name('invitation.show');

// A report card's QR code opens this: proof the card came from the school (public).
Route::get('/verify/report/{code}', [\App\Http\Controllers\others\TermReportCardController::class, 'verify'])->middleware('throttle:30,1')->name('report-card-verify');

// Admin Setup (Public with token)
Route::middleware('web')->group(function () {
  Route::get('/admin-setup/{token}', [AdminSetupController::class, 'setup'])->name('admin.setup');
  Route::post('/complete-setup', [AdminSetupController::class, 'completeSetup'])->name('completeSetup');
});

// ==================================================================
// 2FA SETUP (Authenticated, requires 2fa middleware)
// ==================================================================
Route::middleware(['auth', '2fa'])->group(function () {
  Route::get('/two-factor-setup/{method}', [TwoFactorController::class, 'setup'])->name('two-factor.setup');
  Route::post('/two-factor-enable/{method}', [TwoFactorController::class, 'enable'])->name('two-factor.enable');
  Route::get('/two-factor-verify/{method}', [TwoFactorController::class, 'showVerificationForm'])->name('two-factor.verify.form');
  Route::post('/two-factor-verify/{method}', [TwoFactorController::class, 'verify'])->name('two-factor.verify');
  Route::get('/2fa-notice', [TwoFactorController::class, 'showNotice'])->name('2fa.notice');
  Route::post('2fa/authenticate', [QrTwoFactorController::class, 'authenticate'])->name('2fa.authenticate');
  Route::get('/two-factor/qr-setup', [TwoFactorController::class, 'qrSetup'])->name('two-factor.qrSetup');
  Route::post('/two-factor-verify-setup', [TwoFactorController::class, 'verifySetup'])->name('2fa.verify-setup');
});

// 2FA setup confirmation for the email method (was an unauthenticated
// 2fa/{email,qr}/{generate,send,validate} block pointing at missing methods).
Route::middleware(['auth', '2fa'])->post('2fa/email/validate', [EmailTwoFactorController::class, 'verify'])->name('two-factor.email.confirm');

// ==================================================================
// FULLY PROTECTED AREA (auth + 2fa + block.developer)
// ==================================================================
Route::middleware(['auth', '2fa', 'check.twofactor', 'block.developer'])->group(function () {

  // ==================================================================
  // DASHBOARD & ANALYTICS (No specific permission - all authenticated users)
  // ==================================================================
  Route::get('/partials/school-partials', [AnalyticsController::class, 'index'])->name('school-partials');
  Route::get('/partials/school-partials/fees-comparison/{period?}', [AnalyticsController::class, 'getFeesComparison'])
    ->where('period', 'current_term|current_month|last_month|last_quarter');

  // Footer pages: help, contact and legal (facts come from config/support.php)
  Route::view('/help', 'content.support.help')->name('support.help');
  Route::view('/contact', 'content.support.contact')->name('support.contact');
  Route::view('/privacy', 'content.support.privacy')->name('support.privacy');
  Route::view('/terms-of-use', 'content.support.terms')->name('support.terms');

  // ==================================================================
  // AI ASSISTANT (No specific permission)
  // ==================================================================
  Route::get('/ai', fn() => view('content.aiAssistant/ai-form'));
  Route::post('/ai/message', [AnthropicAIController::class, 'sendMessage'])->name('ai.message');

  // ==================================================================
  // USER PROFILE (No specific permission - own profile)
  // ==================================================================
  Route::controller(UserProfileController::class)->group(function () {
    Route::get('/profile', 'index')->name('profile.index');
    Route::post('/profile/password', 'updatePassword')->name('profile.updatePassword');
    Route::post('/profile/email', 'updateEmail')->name('profile.updateEmail');
    Route::post('/deactivate-account', 'deactivateAccount')->name('account.deactivate');
  });

  // ==================================================================
  // SEARCH & NOTIFICATIONS (No specific permission)
  // ==================================================================
  Route::get('/search', [SearchController::class, 'search'])->name('search');
  Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
  Route::get('notifications/{notification}', [NotificationController::class, 'show'])->name('notifications.show');
  Route::post('notifications/mark-all-read', [NotificationController::class, 'markAllAsRead'])->name('notifications.markAllAsRead');
  Route::post('notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
  Route::post('notifications/{notification}/unread', [NotificationController::class, 'markUnread'])->name('notifications.unread');
  Route::get('notifications/filter/{period}', [NotificationController::class, 'filter'])->name('notifications.filter');

  // ==================================================================
  // STUDENTS MODULE
  // ==================================================================


  Route::prefix('students')->name('students.')->group(function () {

    // SPECIFIC ROUTES FIRST (before wildcards to avoid conflicts)
    Route::middleware('can:view students')->group(function () {
      Route::get('/', [StudentController::class, 'index'])->name('index');
      Route::get('/filter', [StudentController::class, 'filter'])->name('filter');
      Route::get('/by-class', [StudentController::class, 'getStudentsByClass'])->name('by-class');
      Route::get('/search', [StudentStatementController::class, 'searchStudents'])->name('search');
      Route::get('/stats', [StudentStatisticsController::class, 'studentsSimpleCountsAndPercentages'])->name('stats');
      Route::get('/export', [StudentController::class, 'export'])->name('export');
    });

    // Quick view route (within students prefix)
    Route::get('/{id}/quick-view', [StudentController::class, 'quickView'])->name('quick-view')->middleware('can:view students');

    Route::middleware('can:edit students')->group(function () {
      Route::get('/bulk-edit', [StudentController::class, 'showBulkEdit'])->name('bulk-edit');
      Route::post('/bulk-edit', [StudentController::class, 'bulkEdit']);
      Route::post('/bulk-edit/preview', [StudentController::class, 'bulkEditPreview'])->name('bulk-edit.preview');

      // ============================================================
      // NEW ROUTE: Bulk Transfer for class changes
      // ============================================================
      Route::post('/bulk-transfer', [StudentController::class, 'bulkTransfer'])->name('bulk-transfer');
    });

    Route::middleware('can:upload students')->group(function () {
      Route::post('/bulk-upload', [StudentController::class, 'bulkUpload'])->name('bulk-upload');
      Route::get('/template', [StudentController::class, 'downloadTemplate'])->name('template');
    });

    Route::middleware('can:deactivate students')->group(function () {
      Route::post('/bulk-deactivate', [StudentController::class, 'bulkDeactivate'])->name('bulk-deactivate');
    });

    // Contact routes (specific paths)
    Route::middleware(['role:admin|setup_assistant|teacher', 'can:contact parents'])->group(function () {
      Route::get('/bulk-contact', [StudentController::class, 'bulkContact'])->name('bulk-contact');
      Route::post('/bulk-contact', [StudentController::class, 'sendBulkContact']);
    });

    // WILDCARD ROUTES LAST
    Route::middleware('can:view students')->group(function () {
      Route::get('/{student}', [StudentController::class, 'show'])->name('show');
      Route::get('/{id}/get-data', [StudentController::class, 'getStudentData'])->name('getData');
    });

    Route::middleware('can:create students')->group(function () {
      Route::get('/create', [StudentController::class, 'create'])->name('create');
      Route::post('/', [StudentController::class, 'store'])->name('store');
    });

    Route::middleware('can:edit students')->group(function () {
      Route::get('/{student}/edit', [StudentController::class, 'edit'])->name('edit');
      Route::put('/{student}', [StudentController::class, 'update'])->name('update');
    });

    Route::middleware('can:delete students')->group(function () {
      Route::delete('/{student}', [StudentController::class, 'destroy'])->name('destroy');
    });

    Route::middleware('can:deactivate students')->group(function () {
      Route::post('/{id}/deactivate', [StudentController::class, 'deactivate'])->name('deactivate');
    });

    Route::middleware('can:reactivate students')->group(function () {
      Route::post('/{id}/reactivate', [StudentController::class, 'reactivate'])->name('reactivate');
    });

    // Student Statements
    Route::middleware('can:view student statements')->group(function () {
      Route::get('/{student}/statements', [StudentStatementController::class, 'index'])->name('statements');
      Route::get('/{student}/statements/download', [StudentStatementController::class, 'download'])->name('statements.download');
      Route::get('/{student}/report', [StudentStatementController::class, 'generateReport'])->name('statements.report');
      Route::post('/statements/generate', [StudentStatementController::class, 'generateReport'])->name('statements.generate');
      Route::get('/{student}/statements/export/{format}', [StudentStatementController::class, 'exportStatements'])->name('statements.export');
      Route::get('/{student}/statements/print', [StudentStatementController::class, 'printStatements'])->name('statements.print');

      // Repair statements (remove duplicates and recalculate balances)
      Route::post('/{student}/statements/repair', [StudentStatementController::class, 'repairStatements'])
        ->name('statements.repair')
        ->middleware('role:admin|setup_assistant');
    });

    // Student Contact (admin/teacher only)
    Route::middleware(['role:admin|setup_assistant|teacher', 'can:contact parents'])->group(function () {
      Route::get('/{id}/contact', [StudentController::class, 'contact'])->name('contact');
      Route::post('/{id}/contact', [StudentController::class, 'sendContact'])->name('contact.send');
    });

    Route::middleware(['role:admin|setup_assistant|teacher', 'can:view student contacts'])->group(function () {
      Route::get('/{id}/contacts/history', [StudentController::class, 'getContactHistory'])->name('contacts.history');
    });

    // Student Interventions (admin/teacher only)
    Route::middleware(['role:admin|setup_assistant|teacher', 'can:create interventions'])->group(function () {
      Route::get('/{id}/intervention', [StudentController::class, 'intervention'])->name('intervention');
      Route::post('/{id}/intervention', [StudentController::class, 'createIntervention'])->name('intervention.create');
    });

    // Student Attendance (admin/teacher only)
    Route::middleware(['role:admin|setup_assistant|teacher'])->group(function () {
      Route::middleware('can:create attendance plans')->group(function () {
        Route::get('/{id}/attendance/plan', [AttendanceController::class, 'plan'])->name('attendance.plan');
        Route::post('/{id}/attendance/plan', [AttendanceController::class, 'createPlan'])->name('attendance.plan.create');
      });
      Route::middleware('can:manage attendance check-ins')->group(function () {
        Route::post('/{id}/attendance/quick-check', [AttendanceController::class, 'quickCheck'])->name('attendance.quick-check');
      });
      Route::middleware('can:view attendance')->group(function () {
        Route::get('/{id}/attendance/history', [AttendanceController::class, 'getAttendanceHistory'])->name('attendance.history');
      });
    });
  });

  // Bulk Students Upload (separate from /students prefix)
  Route::middleware('can:upload students')->group(function () {
    Route::get('students/bulk/upload', [BulkStudentsController::class, 'index'])->name('bulk-students.index');
    Route::post('students/bulk/upload', [BulkStudentsController::class, 'bulkUpload'])->name('bulk-students.upload');
    Route::post('students/bulk/save', [BulkStudentsController::class, 'bulkSave'])->name('bulk-students.save');
    Route::post('students/bulk/read', [BulkStudentsController::class, 'read'])->name('bulk-students.read');
    Route::post('students/bulk/check', [BulkStudentsController::class, 'check'])->name('bulk-students.check');
    Route::post('students/bulk/import', [BulkStudentsController::class, 'save'])->name('bulk-students.import');
    Route::post('students/bulk/imports/{studentImport}/undo', [BulkStudentsController::class, 'undo'])->whereNumber('studentImport')->name('bulk-students.undo');
    Route::get('students/bulk/update-sheet', [BulkStudentsController::class, 'updateSheet'])->name('bulk-students.update-sheet');
  });

  // Student API Routes (outside prefix to avoid conflicts)
  // Use the dedicated API StudentSearchController for consistent JSON shape
  // Exempt from the developer-blocking middleware to avoid 404s when accessed within authenticated session
  Route::get('/api/students/search', [StudentSearchController::class, 'search'])
    ->name('api.students.search')
    ->withoutMiddleware([BlockDeveloperFromSchoolRoutes::class]);
  Route::get('/api/students/bulk-contact-list', [StudentController::class, 'getStudentsForBulkContact'])->name('api.students.bulk-contact-list');
  Route::get('/api/student-stats/gender-level-ratio', [StudentStatisticsController::class, 'genderLevelRatio']);
  Route::get('/api/get-fees-structure/class/{classId}', [BulkStudentsController::class, 'getFeesStructureByClassId']);

  // ==================================================================
  // PROMOTIONS & DEMOTIONS
  // ==================================================================
  Route::middleware('can:promote students')->group(function () {
    Route::get('promotions', [PromotionController::class, 'index'])->name('promotions.index');
    Route::post('promotions/review', [PromotionController::class, 'review'])->name('promotions.review');
    Route::get('promotions/review', fn() => redirect()->route('promotions.index'));
    Route::post('promotions/run', [PromotionController::class, 'run'])->name('promotions.run');
    Route::get('promotions/runs/{run}', [PromotionController::class, 'show'])->whereNumber('run')->name('promotions.runs.show');
    Route::post('promotions/runs/{run}/undo', [PromotionController::class, 'undo'])->whereNumber('run')->name('promotions.runs.undo');
  });

  // Moving students between streams of the same level
  Route::middleware('can:manage stream moves')->group(function () {
    Route::get('streams', [StreamMoveController::class, 'index'])->name('streams.index');
    Route::post('streams/check', [StreamMoveController::class, 'check'])->name('streams.check');
    Route::post('streams/move', [StreamMoveController::class, 'move'])->name('streams.move');
    Route::post('streams/moves/{move}/undo', [StreamMoveController::class, 'undo'])->whereNumber('move')->name('streams.undo');
  });

  Route::middleware('can:demote students')->group(function () {
    Route::post('/students/{student}/demote', [DemotionController::class, 'demoteStudent'])->name('demotion.store');
  });

  // ==================================================================
  // TEACHERS MODULE
  // ==================================================================
  Route::prefix('teachers')->name('teachers.')->group(function () {
    Route::middleware('can:view teachers')->group(function () {
      Route::get('/', [TeacherController::class, 'index'])->name('index');
      Route::get('/{teacher}', [TeacherController::class, 'show'])->name('show');
    });

    Route::middleware('can:create teachers')->group(function () {
      Route::get('/create', [TeacherController::class, 'create'])->name('create');
      Route::post('/', [TeacherController::class, 'store'])->name('store');
    });

    Route::middleware('can:edit teachers')->group(function () {
      Route::get('/{teacher}/edit', [TeacherController::class, 'edit'])->name('edit');
      Route::put('/{teacher}', [TeacherController::class, 'update'])->name('update');
    });

    Route::middleware('can:delete teachers')->group(function () {
      Route::delete('/{teacher}', [TeacherController::class, 'destroy'])->name('destroy');
    });

    Route::middleware('can:deactivate teachers')->group(function () {
      Route::post('/{teacher}/deactivate', [TeacherController::class, 'deactivate'])->name('deactivate');
    });
  });

  // Teacher API Routes
  Route::get('/get-teachers', [TeacherController::class, 'getTeachers'])->name('teachers.get')->middleware('can:view teachers');

  // Who teaches what: each subject's teacher per class and year, and the marks rule.
  Route::prefix('subject-teachers')->name('subject-teachers.')->group(function () {
    Route::get('/', [SubjectTeacherController::class, 'index'])->name('index')->middleware('can:view teachers');
    Route::post('/assign', [SubjectTeacherController::class, 'assign'])->name('assign')->middleware('can:edit teachers');
    Route::post('/suggestions', [SubjectTeacherController::class, 'acceptSuggestions'])->name('suggestions')->middleware('can:edit teachers');
    Route::post('/copy', [SubjectTeacherController::class, 'copyYear'])->name('copy')->middleware('can:edit teachers');
    Route::post('/rule', [SubjectTeacherController::class, 'rule'])->name('rule')->middleware('can:manage exams');
  });

  // Duty roster: who is on duty each turn of the term, and the daily duty report.
  // Everyone signed in can see it; the team on duty writes reports; managing teachers edits turns.
  Route::prefix('duty')->name('duty.')->group(function () {
    Route::get('/', [DutyController::class, 'index'])->name('index');
    Route::get('/report', [DutyController::class, 'report'])->name('report');
    Route::post('/report', [DutyController::class, 'saveReport'])->name('report.save');
    Route::post('/fill', [DutyController::class, 'fill'])->name('fill')->middleware('can:edit teachers');
    Route::post('/turn', [DutyController::class, 'setTurn'])->name('turn')->middleware('can:edit teachers');
    Route::post('/types', [DutyController::class, 'addType'])->name('types.add')->middleware('can:edit teachers');
  });

  // ==================================================================
  // CLASSES MODULE
  // ==================================================================
  Route::prefix('classes')->name('classes.')->group(function () {

    // SPECIFIC ROUTES FIRST
    Route::middleware('can:view classes')->group(function () {
      Route::get('/', [ClassController::class, 'index'])->name('index');
      Route::get('/list', [ClassController::class, 'list'])->name('list_classes');
      Route::get('/deactivated', [ClassController::class, 'deactivated'])->name('deactivated');
    });

    Route::middleware('can:deactivate classes')->group(function () {
      Route::patch('/{id}/deactivate', [ClassController::class, 'deactivate'])->name('deactivate');
    });

    Route::middleware('can:activate classes')->group(function () {
      Route::patch('/{id}/reactivate', [ClassController::class, 'reactivate'])->name('reactivate');
    });

    // AJAX endpoint for class details (NEW)
    Route::get('/{id}/details', [App\Http\Controllers\others\ClassController::class, 'getClassDetails'])
      ->name('classes.details')->middleware('can:view classes');

    // AJAX endpoint for searching classes (NEW)
    Route::get('/search', [App\Http\Controllers\others\ClassController::class, 'searchClasses'])
      ->name('classes.search')->middleware('can:view classes');

    // API endpoints for Classes Hub (students list and reports)
    Route::get('/{classId}/students', [App\Http\Controllers\others\ClassController::class, 'apiGetStudents'])
      ->name('api.students')->middleware('can:view classes');
    Route::get('/{classId}/reports', [App\Http\Controllers\others\ClassController::class, 'apiGetReports'])
      ->name('api.reports')->middleware('can:view classes');
    Route::get('/{classId}/metrics', [App\Http\Controllers\others\ClassController::class, 'apiGetClassMetrics'])
      ->name('api.metrics')->middleware('can:view classes');
    Route::get('/{classId}/marks', [App\Http\Controllers\others\ClassController::class, 'apiGetMarks'])
      ->name('api.marks')->middleware('can:view classes');

    // Static paths must come before the /{class} wildcard
    Route::middleware('can:create classes')->group(function () {
      Route::get('/create', [ClassController::class, 'create'])->name('create');
      Route::post('/', [ClassController::class, 'store'])->name('store');
    });

    // WILDCARD ROUTES LAST
    Route::middleware('can:view classes')->group(function () {
      Route::get('/{class}', [ClassController::class, 'show'])->name('show');
    });


    Route::middleware('can:edit classes')->group(function () {
      Route::get('/{class}/edit', [ClassController::class, 'edit'])->name('edit');
      Route::put('/{class}', [ClassController::class, 'update'])->name('update');
    });

    Route::middleware('can:delete classes')->group(function () {
      Route::delete('/{class}', [ClassController::class, 'destroy'])->name('destroy');
    });
  });

// ==================================================================
// DEPARTMENTS MODULE (with AJAX support for modals)
// ==================================================================
  Route::middleware('can:view departments')->group(function () {
    Route::prefix('departments')->name('departments.')->group(function () {

      // Search route FIRST (before wildcard)
      Route::get('/search', [DepartmentController::class, 'search'])->name('search');

      // Main CRUD routes (support both page load and AJAX)
      Route::get('/', [DepartmentController::class, 'index'])->name('index');
      Route::get('/create', [DepartmentController::class, 'create'])->name('create')->middleware('can:manage departments');
      Route::post('/', [DepartmentController::class, 'store'])->name('store')->middleware('can:manage departments');

      // Show route - returns JSON with HTML partial for AJAX, full page otherwise
      Route::get('/{department}', [DepartmentController::class, 'show'])->name('show');

      // Edit route - returns JSON with HTML partial for AJAX, full page otherwise
      Route::get('/{department}/edit', [DepartmentController::class, 'edit'])->name('edit')->middleware('can:manage departments');

      // Update and Delete
      Route::put('/{department}', [DepartmentController::class, 'update'])->name('update')->middleware('can:manage departments');
      Route::delete('/{department}', [DepartmentController::class, 'destroy'])->name('destroy')->middleware('can:manage departments');

      // Department-Teacher relationships (all support AJAX)
      Route::post('/{department}/teachers', [DepartmentController::class, 'addTeachers'])->name('teachers.add')->middleware('can:manage departments');
      Route::delete('/{department}/teachers/{teacher}', [DepartmentController::class, 'removeTeacher'])->name('teachers.remove')->middleware('can:manage departments');
      Route::patch('/{department}/teachers/{teacher}', [DepartmentController::class, 'updateTeacherDetails'])->name('teachers.update')->middleware('can:manage departments');

      // HOD management
      Route::post('/{department}/hod', [DepartmentController::class, 'assignHod'])->name('hod.assign')->middleware('can:manage departments');
      Route::get('/{department}/eligible-hods', [DepartmentController::class, 'getEligibleHods'])->name('hod.eligible')->middleware('can:manage departments');

      // Subject assignment
      Route::post('/{department}/subjects', [DepartmentController::class, 'assignSubjects'])->name('subjects.assign')->middleware('can:manage departments');
      Route::delete('/{department}/subjects/{subject}', [DepartmentController::class, 'removeSubject'])->name('subjects.remove')->middleware('can:manage departments');
      Route::get('/{department}/assignable-subjects', [DepartmentController::class, 'getAssignableSubjects'])->name('subjects.assignable')->middleware('can:manage departments');

      // Optional: Dedicated AJAX endpoint for department details (if you want separate from show)
      // Route::get('/{department}/details', [DepartmentController::class, 'getDetails'])->name('details');
    });
  });

  // ==================================================================
  // RECEIPTS
  // ==================================================================
  Route::prefix('receipts')->name('receipts.')->group(function () {
    Route::get('/', [ReceiptController::class, 'index'])->middleware('can:view receipts')->name('index');
    Route::middleware('can:print receipts')->group(function () {
      Route::get('/statement/{statement}', [ReceiptController::class, 'forStatement'])->whereNumber('statement')->name('for-statement');
      Route::get('/{receipt}', [ReceiptController::class, 'show'])->whereNumber('receipt')->name('show');
      Route::get('/{receipt}/print', [ReceiptController::class, 'printView'])->whereNumber('receipt')->name('print');
      Route::get('/{receipt}/pdf', [ReceiptController::class, 'pdf'])->whereNumber('receipt')->name('pdf');
    });
    Route::post('/{receipt}/cancel', [ReceiptController::class, 'cancel'])->whereNumber('receipt')->middleware('can:cancel receipts')->name('cancel');
  });

  // ==================================================================
  // SCHOOL COLOUR (Settings → Branding)
  // ==================================================================
  Route::prefix('settings/branding')->name('settings.branding')->middleware('can:edit school settings')->group(function () {
    Route::get('/', [BrandingController::class, 'show']);
    Route::get('/preview', [BrandingController::class, 'preview'])->name('.preview');
    Route::put('/', [BrandingController::class, 'update'])->name('.update');
    Route::delete('/', [BrandingController::class, 'reset'])->name('.reset');
    Route::post('/logo', [BrandingController::class, 'uploadLogo'])->name('.logo');
    Route::delete('/logo', [BrandingController::class, 'removeLogo'])->name('.logo.remove');
    Route::put('/watermark', [BrandingController::class, 'watermark'])->name('.watermark');
  });

  // ==================================================================
  // TERMS MODULE
  // ==================================================================
  Route::prefix('terms')->name('terms.')->group(function () {
    Route::middleware('can:view terms')->group(function () {
      Route::get('/', [TermController::class, 'index'])->name('index');
    });

    Route::middleware('can:create terms')->group(function () {
      Route::post('/setup', [TermController::class, 'setup'])->name('setup');
    });

    Route::middleware('can:edit terms')->group(function () {
      Route::put('/{term}', [TermController::class, 'update'])->name('update');
      Route::post('/{term}/confirm', [TermController::class, 'confirm'])->name('confirm');
      Route::delete('/{term}', [TermController::class, 'destroy'])->name('destroy');
    });

    Route::middleware('can:edit terms')->group(function () {
      // Run the full term update job manually
      Route::post('/run-update-job', [TermController::class, 'runUpdateJob'])
        ->name('run-update-job');

      // Quick refresh term status (lighter operation)
      Route::post('/refresh-status', [TermController::class, 'refreshTermStatus'])
        ->name('refresh-status');

      // Force set a specific term as current (override)
      Route::post('/{term}/force-current', [TermController::class, 'forceSetCurrent'])
        ->name('force-current');

      // Term sync diagnostics and fixes
      Route::get('/diagnostics', [TermController::class, 'getDiagnostics'])
        ->name('diagnostics');

      Route::post('/quick-sync', [TermController::class, 'quickSync'])
        ->name('quick-sync');

      Route::post('/full-sync', [TermController::class, 'fullSync'])
        ->name('full-sync');

    });

    // Re-onboarding a school that missed a whole term or more
    Route::get('/reonboarding', [ReonboardingController::class, 'show'])->name('reonboarding.show')->middleware('can:reonboard school');
    Route::post('/reonboarding/class-list', [ReonboardingController::class, 'roster'])->name('reonboarding.roster')->middleware('can:reonboard school');
    Route::post('/reonboarding/preview', [ReonboardingController::class, 'preview'])->name('reonboarding.preview')->middleware('can:reonboard school');
    Route::post('/reonboarding/discard', [ReonboardingController::class, 'discard'])->name('reonboarding.discard')->middleware('can:reonboard school');
    Route::post('/reonboarding/apply', [ReonboardingController::class, 'apply'])->name('reonboarding.apply')->middleware('can:reonboard school');
  });

  // ==================================================================
  // ACADEMIC YEARS MODULE
  // ==================================================================
  Route::middleware('can:view academic years')->prefix('academic-years')->name('academic-years.')->group(function () {
    Route::get('/', [AcademicYearController::class, 'index'])->name('index');
    Route::get('/{year}', [AcademicYearController::class, 'show'])->name('show');
    Route::get('/{year}/closure-preview', [AcademicYearController::class, 'showClosurePreview'])->name('closure-preview');
    Route::get('/{year}/preview-json', [AcademicYearController::class, 'getClosurePreviewJson'])->name('preview-json');
    Route::post('/{year}/close', [AcademicYearController::class, 'closeYear'])->name('close')->middleware('can:close academic years');
    Route::post('/{year}/reopen', [AcademicYearController::class, 'reopenYear'])->name('reopen')->middleware('can:close academic years');
  });

  // ==================================================================
  // SUBJECTS MODULE (Academic)
  // ==================================================================
  Route::prefix('subjects')->name('subjects.')->group(function () {
    Route::get('/', [SubjectController::class, 'index'])->name('index')->middleware('can:view subjects');
    Route::post('/', [SubjectController::class, 'store'])->name('store')->middleware('can:create subjects');
    Route::get('/combinations', [SubjectCombinationController::class, 'index'])->name('combinations.index')->middleware('can:view subjects');
    Route::post('/combinations', [SubjectCombinationController::class, 'store'])->name('combinations.store')->middleware('can:manage subject combinations');
    Route::put('/combinations/settings', [SubjectCombinationController::class, 'updateSettings'])->name('combinations.settings')->middleware('can:manage subject combinations');
    Route::put('/combinations/rules', [SubjectCombinationController::class, 'updateRules'])->name('combinations.rules')->middleware('can:manage subject combinations');
    Route::post('/combinations/rules/reset', [SubjectCombinationController::class, 'resetRules'])->name('combinations.rules.reset')->middleware('can:manage subject combinations');
    Route::put('/combinations/elective-rules', [SubjectCombinationController::class, 'updateElectiveRules'])->name('combinations.elective-rules')->middleware('can:manage subject combinations');
    Route::put('/combinations/{combination}', [SubjectCombinationController::class, 'update'])->whereNumber('combination')->name('combinations.update')->middleware('can:manage subject combinations');
    Route::delete('/combinations/{combination}', [SubjectCombinationController::class, 'destroy'])->whereNumber('combination')->name('combinations.destroy')->middleware('can:manage subject combinations');
    Route::patch('/combinations/{combination}/toggle', [SubjectCombinationController::class, 'toggle'])->whereNumber('combination')->name('combinations.toggle')->middleware('can:manage subject combinations');
    Route::get('/assign', [StudentSubjectController::class, 'assign'])->name('assign')->middleware('permission:manage subject combinations|approve subject changes');
    Route::post('/assign/{class}', [StudentSubjectController::class, 'bulkAssign'])->whereNumber('class')->name('assign.store')->middleware('permission:manage subject combinations|approve subject changes');
    Route::post('/students/{student}/electives', [StudentSubjectController::class, 'setElectives'])->whereNumber('student')->name('students.electives')->middleware('permission:manage subject combinations|approve subject changes');
    Route::post('/students/{student}/combination', [StudentSubjectController::class, 'setCombination'])->whereNumber('student')->name('students.combination')->middleware('permission:manage subject combinations|approve subject changes');
    Route::post('/students/{student}/requests', [StudentSubjectController::class, 'requestChange'])->whereNumber('student')->name('students.request')->middleware('permission:manage subject combinations|approve subject changes');
    Route::patch('/students/{student}/extra-elective', [StudentSubjectController::class, 'toggleExtraElective'])->whereNumber('student')->name('students.extra')->middleware('permission:manage subject combinations|approve subject changes');
    Route::get('/changes', [StudentSubjectController::class, 'changes'])->name('changes')->middleware('permission:manage subject combinations|approve subject changes');
    Route::post('/changes/{change}/approve', [StudentSubjectController::class, 'approve'])->whereNumber('change')->name('changes.approve')->middleware('permission:manage subject combinations|approve subject changes');
    Route::post('/changes/{change}/reject', [StudentSubjectController::class, 'reject'])->whereNumber('change')->name('changes.reject')->middleware('permission:manage subject combinations|approve subject changes');
    Route::post('/changes/{change}/cancel', [StudentSubjectController::class, 'cancel'])->whereNumber('change')->name('changes.cancel')->middleware('permission:manage subject combinations|approve subject changes');
    Route::get('/{subject}', [SubjectController::class, 'show'])->name('show')->middleware('can:view subjects');
    Route::put('/{subject}', [SubjectController::class, 'update'])->name('update')->middleware('can:edit subjects');
    Route::delete('/{subject}', [SubjectController::class, 'destroy'])->name('destroy')->middleware('can:delete subjects');
    Route::patch('/{subject}/toggle-status', [SubjectController::class, 'toggleStatus'])->name('toggle-status')->middleware('can:edit subjects');
    Route::post('/seed-defaults', [SubjectController::class, 'seedDefaults'])->name('seed-defaults')->middleware('can:create subjects');
    Route::post('/reorder', [SubjectController::class, 'reorder'])->name('reorder')->middleware('can:edit subjects');
    Route::get('/api/for-class', [SubjectController::class, 'forClass'])->name('for-class')->middleware('can:view subjects');
    Route::get('/api/for-class-grouped', [SubjectController::class, 'forClassGrouped'])->name('for-class-grouped')->middleware('can:view subjects');
  });

  // ==================================================================
  // GRADING SCALES MODULE (Academic)
  // ==================================================================
  Route::prefix('grading-scales')->name('grading-scales.')->group(function () {
    Route::get('/', [GradingScaleController::class, 'index'])->name('index')->middleware('can:view grading-scales');
    Route::post('/', [GradingScaleController::class, 'store'])->name('store')->middleware('can:create grading-scales');
    Route::get('/{gradingScale}', [GradingScaleController::class, 'show'])->name('show')->middleware('can:view grading-scales');
    Route::put('/{gradingScale}', [GradingScaleController::class, 'update'])->name('update')->middleware('can:edit grading-scales');
    Route::delete('/{gradingScale}', [GradingScaleController::class, 'destroy'])->name('destroy')->middleware('can:delete grading-scales');
    Route::patch('/{gradingScale}/toggle-status', [GradingScaleController::class, 'toggleStatus'])->name('toggle-status')->middleware('can:edit grading-scales');
    Route::patch('/{gradingScale}/set-default', [GradingScaleController::class, 'setDefault'])->name('set-default')->middleware('can:edit grading-scales');
    Route::post('/seed-defaults', [GradingScaleController::class, 'seedDefaults'])->name('seed-defaults')->middleware('can:create grading-scales');
    Route::post('/calculate-grade', [GradingScaleController::class, 'calculateGrade'])->name('calculate-grade')->middleware('can:view grading-scales');
    Route::get('/api/for-level', [GradingScaleController::class, 'forEducationLevel'])->name('for-level')->middleware('can:view grading-scales');
  });

  // ==================================================================
  // EXAMS MODULE (Academic)
  // ==================================================================
  Route::prefix('exams')->name('exams.')->group(function () {
    Route::get('/', [ExamController::class, 'index'])->name('index')->middleware('can:view exams');
    Route::post('/', [ExamController::class, 'store'])->name('store')->middleware('can:manage exams');
    Route::get('/{exam}', [ExamController::class, 'show'])->name('show')->middleware('can:view exams');
    Route::put('/{exam}', [ExamController::class, 'update'])->name('update')->middleware('can:manage exams');
    Route::delete('/{exam}', [ExamController::class, 'destroy'])->name('destroy')->middleware('can:manage exams');
    Route::patch('/{exam}/status', [ExamController::class, 'updateStatus'])->name('update-status')->middleware('can:manage exams');
    Route::post('/{exam}/publish', [ExamController::class, 'publishResults'])->name('publish')->middleware('can:publish exam results');
    Route::post('/{exam}/unpublish', [ExamController::class, 'unpublishResults'])->name('unpublish')->middleware('can:publish exam results');
    Route::post('/{exam}/duplicate', [ExamController::class, 'duplicate'])->name('duplicate')->middleware('can:manage exams');
    Route::post('/{exam}/reopen', [ExamController::class, 'reopenEntry'])->name('reopen')->middleware('can:manage exams');
    Route::post('/{exam}/close-entry', [ExamController::class, 'closeEntry'])->name('close-entry')->middleware('can:manage exams');
    Route::put('/{exam}/timetable', [ExamController::class, 'updateTimetable'])->name('timetable')->middleware('can:manage exams');
    Route::get('/api/for-term', [ExamController::class, 'forTerm'])->name('for-term')->middleware('can:view exams');
    Route::get('/api/term-setup', [ExamController::class, 'termSetupPlan'])->name('term-setup.plan')->middleware('can:manage exams');
    Route::post('/term-setup', [ExamController::class, 'setupTerm'])->name('term-setup')->middleware('can:manage exams');
    Route::post('/weights', [ExamController::class, 'saveWeights'])->name('weights')->middleware('can:manage exams');
  });

  // ==================================================================
  // UCE SCHOOL-BASED ASSESSMENT (what goes to UNEB)
  Route::prefix('uneb-ca')->name('uneb-ca.')->group(function () {
    Route::get('/', [UnebCaController::class, 'index'])->name('index')->middleware('can:view results');
    Route::get('/{class}/download', [UnebCaController::class, 'download'])->name('download')->middleware('can:view results');
  });

  // UCE PROJECTS (S3–S4 integrated project)
  Route::prefix('projects')->name('projects.')->group(function () {
    Route::get('/', [ProjectController::class, 'index'])->name('index')->middleware('can:view results');
    Route::post('/learner/{student}', [ProjectController::class, 'save'])->name('save')->middleware('can:enter marks');
    Route::post('/class/{class}/theme', [ProjectController::class, 'setTheme'])->name('theme')->middleware('can:enter marks');
  });

  // O-level topic scores were retired: continuous assessment is the
  // activities of integration (A1, A2 …) entered on the mark sheet.
  Route::get('topic-scores', fn() => redirect()->route('exams.index')
    ->with('success', 'Topic scores are no longer used. Create activities of integration (A1, A2, A3) and enter scores from 0.9 to 3.0 on the mark sheet.'))
    ->name('topic-scores.index')->middleware('can:view results');

  // RESULTS / MARKS ENTRY MODULE (Academic)
  // ==================================================================
  Route::prefix('results')->name('results.')->group(function () {
    Route::get('/', [ResultController::class, 'index'])->name('index')->middleware('can:view results');
    Route::get('/marks-entry', [ResultController::class, 'marksEntry'])->name('marks-entry')->middleware('can:enter marks');
    Route::post('/save-marks', [ResultController::class, 'saveMarks'])->name('save-marks')->middleware('can:enter marks');
    Route::post('/save-single-mark', [ResultController::class, 'saveSingleMark'])->name('save-single-mark')->middleware('can:enter marks');
    Route::get('/class-summary', [ResultController::class, 'classSummary'])->name('class-summary')->middleware('can:view results');
    Route::post('/recalculate', [ResultController::class, 'recalculate'])->name('recalculate')->middleware('can:enter marks');
    Route::get('/bulk-template', [ResultController::class, 'bulkTemplate'])->name('bulk-template')->middleware('can:enter marks');
    Route::post('/bulk-import', [ResultController::class, 'bulkImport'])->name('bulk-import')->middleware('can:enter marks');

    // API endpoints
    Route::get('/api/entry-status', [ResultController::class, 'apiGetEntryStatus'])->name('api.entry-status')->middleware('can:view results');
    Route::get('/api/marks-data', [ResultController::class, 'apiGetMarksData'])->name('api.marks-data')->middleware('can:view results');
    Route::get('/api/exam-subjects', [ResultController::class, 'getExamSubjects'])->name('api.exam-subjects')->middleware('can:view results');
    Route::get('/api/exam-classes', [ResultController::class, 'getExamClasses'])->name('api.exam-classes')->middleware('can:view results');
  });

  // ==================================================================
  // REPORT CARDS MODULE
  // ==================================================================
  // Term report cards for every level (TermReportCardController). Route names
  // stay report-cards.* for the page; term-cards.* for the rest.
  Route::get('/report-cards', [TermReportCardController::class, 'index'])->name('report-cards.index')->middleware('can:view report cards');
  Route::prefix('report-cards')->name('term-cards.')->group(function () {
    Route::get('/learner/{student}', [TermReportCardController::class, 'show'])->name('show')->middleware('can:view report cards');
    Route::get('/learner/{student}/pdf', [TermReportCardController::class, 'pdf'])->name('pdf')->middleware('can:view report cards');
    Route::get('/class/{class}/pdf', [TermReportCardController::class, 'classPdf'])->name('class-pdf')->middleware('can:view report cards');
    Route::get('/class/{class}/summary', [TermReportCardController::class, 'summary'])->name('summary')->middleware('can:view report cards');
    Route::get('/comments', [TermReportCardController::class, 'comments'])->name('comments')->middleware('can:enter marks');
    Route::post('/comments', [TermReportCardController::class, 'saveRemark'])->name('comments.save')->middleware('can:enter marks');
    Route::post('/class/{class}/fill-comments', [TermReportCardController::class, 'fillSuggestions'])->name('comments.fill')->middleware('can:enter marks');
    Route::post('/learner/{student}/photo', [TermReportCardController::class, 'uploadPhoto'])->name('photo')->middleware('can:edit students');
    Route::delete('/learner/{student}/photo', [TermReportCardController::class, 'removePhoto'])->name('photo.remove')->middleware('can:edit students');
    Route::post('/photos', [TermReportCardController::class, 'uploadByNumber'])->name('photos.bulk')->middleware('can:edit students');
    Route::post('/settings', [TermReportCardController::class, 'saveSettings'])->name('settings')->middleware('can:edit school settings');
  });

  // ==================================================================
  // ATTENDANCE MODULE
  // ==================================================================
  Route::prefix('attendance')->name('attendance.')->group(function () {
    Route::middleware('can:view attendance')->group(function () {
      Route::get('/', [AttendanceController::class, 'index'])->name('index');
      Route::get('/analytics', [AttendanceController::class, 'getAnalytics'])->name('analytics');
      Route::get('/calendar', [AttendanceController::class, 'calendar'])->name('calendar');
      Route::get('/calendar/data', [AttendanceController::class, 'calendarData'])->name('calendar.data');
      Route::get('/calendar/day', [AttendanceController::class, 'calendarDay'])->name('calendar.day');
      Route::get('/calendar/summary', [AttendanceController::class, 'calendarSummary'])->name('calendar.summary');
      Route::get('/calendar/alerts', [AttendanceController::class, 'calendarAlerts'])->name('calendar.alerts');
    });

    Route::middleware('can:mark attendance')->group(function () {
      Route::get('/mark', [AttendanceController::class, 'markAttendance'])->name('mark');
      Route::post('/mark/bulk', [AttendanceController::class, 'storeBulkAttendance'])->name('store-bulk');
      Route::post('/mark/quick-all-present', [AttendanceController::class, 'quickMarkAllPresent'])->name('quick-all-present');
    });

    Route::middleware('can:manage attendance check-ins')->group(function () {
      Route::get('/daily-check-in', [AttendanceController::class, 'dailyCheckIn'])->name('daily-check-in');
      Route::post('/check-in', [AttendanceController::class, 'storeCheckIn'])->name('store-check-in');
    });

    // Attendance Plans Sub-module
    Route::prefix('plans')->name('plans.')->group(function () {
      Route::middleware('can:view attendance plans')->group(function () {
        Route::get('/', [AttendancePlanController::class, 'index'])->name('index');
        Route::get('/analytics', [AttendancePlanController::class, 'getAnalytics'])->name('analytics');
      });

      Route::middleware('can:create attendance plans')->group(function () {
        Route::get('/create', [AttendancePlanController::class, 'create'])->name('create');
        Route::post('/', [AttendancePlanController::class, 'store'])->name('store');
        Route::get('/record/{student}', [AttendancePlanController::class, 'record'])->whereNumber('student')->name('record');
      });

      Route::middleware('can:edit attendance plans')->group(function () {
        Route::put('/{id}/progress', [AttendancePlanController::class, 'updateProgress'])->name('update-progress');
        Route::get('/{id}/details', [AttendancePlanController::class, 'editDetails'])->name('edit-details');
        Route::put('/{id}/details', [AttendancePlanController::class, 'updateDetails'])->name('update-details');
        Route::put('/{id}/complete', [AttendancePlanController::class, 'complete'])->name('complete');
        Route::put('/{id}/status', [AttendancePlanController::class, 'changeStatus'])->name('change-status');
        Route::get('/{id}/check-in', [AttendancePlanController::class, 'checkIn'])->name('check-in');
        Route::post('/{id}/check-in', [AttendancePlanController::class, 'storeCheckIn'])->name('store-check-in');
      });

      // WILDCARD ROUTE LAST (after all specific routes)
      Route::middleware('can:view attendance plans')->group(function () {
        Route::get('/{id}', [AttendancePlanController::class, 'show'])->name('show');
      });
    });

    // Attendance Reports Sub-module
    Route::prefix('reports')->name('reports.')->group(function () {
      Route::middleware('can:view attendance')->group(function () {
        Route::get('/', [AttendanceReportController::class, 'index'])->name('index');
        Route::get('/class', [AttendanceReportController::class, 'classReport'])->name('class');
        Route::get('/student', [AttendanceReportController::class, 'studentReport'])->name('student');
        Route::get('/summary', [AttendanceReportController::class, 'summaryReport'])->name('summary');
        Route::get('/class/pdf', [AttendanceReportController::class, 'exportClassPdf'])->name('class.pdf');
        Route::get('/class/excel', [AttendanceReportController::class, 'exportClassExcel'])->name('class.excel');
        Route::get('/student/pdf', [AttendanceReportController::class, 'exportStudentPdf'])->name('student.pdf');
      });
    });
  });

  // ==================================================================
  // FEES & PAYMENTS MODULE
  // ==================================================================

  // Fee Structures
  Route::prefix('feesStructures')->name('feesStructures.')->group(function () {
    Route::middleware('can:view fee structures')->group(function () {
      Route::get('/', [FeesStructureController::class, 'index'])->name('index');
      Route::get('/{feesStructure}', [FeesStructureController::class, 'show'])->name('show');
      // Component AJAX endpoints (view)
      Route::get('/{id}/components', [FeesStructureController::class, 'getComponents'])->name('components.index');
      Route::get('/reports/fee-type-breakdown', [FeesStructureController::class, 'getFeeTypeBreakdown'])->name('reports.feeTypeBreakdown');
    });

    Route::middleware('can:create fee structures')->group(function () {
      Route::get('/create', [FeesStructureController::class, 'create'])->name('create');
      Route::post('/', [FeesStructureController::class, 'store'])->name('store');
    });

    Route::middleware('can:edit fee structures')->group(function () {
      Route::get('/{feesStructure}/edit', [FeesStructureController::class, 'edit'])->name('edit');
      Route::put('/{feesStructure}', [FeesStructureController::class, 'update'])->name('update');
      Route::post('/mark-reviewed', [FeesStructureController::class, 'markReviewed'])->name('mark-reviewed');
      Route::post('/{id}/reopen', [FeesStructureController::class, 'reopen'])->whereNumber('id')->name('reopen');
      Route::delete('/{feesStructure}', [FeesStructureController::class, 'destroy'])->name('destroy');
      // Component AJAX endpoints (edit)
      Route::put('/{id}/components', [FeesStructureController::class, 'updateComponents'])->name('components.update');
      Route::delete('/{id}/components', [FeesStructureController::class, 'deleteComponents'])->name('components.destroy');
    });
  });

  // Fee Adjustments
  Route::middleware('can:manage fee adjustments')->group(function () {
    Route::post('/fees-adjustments', [FeesAdjustmentController::class, 'store'])->name('feesAdjustments.store');
    Route::get('/fees-adjustments/{id}/edit', [FeesAdjustmentController::class, 'edit'])->name('feesAdjustments.edit');
    Route::put('/fees-adjustments/{id}', [FeesAdjustmentController::class, 'update'])->name('feesAdjustments.update');
    Route::delete('/fees-adjustments/{id}', [FeesAdjustmentController::class, 'destroy'])->name('feesAdjustments.destroy');

    // Bulk Fee Adjustments
    Route::get('/bulk-fee-adjustments', [BulkFeeAdjustmentController::class, 'index'])->name('bulk-fee-adjustments.index');
    Route::get('/bulk-fee-adjustments/students', [BulkFeeAdjustmentController::class, 'getStudentsByClasses'])->name('bulk-fee-adjustments.students');
    Route::post('/bulk-fee-adjustments', [BulkFeeAdjustmentController::class, 'process'])->name('bulk-fee-adjustments.process');
    Route::post('/api/students/by-classes', [BulkFeeAdjustmentController::class, 'getStudentsByClasses'])->name('api.students.by-classes');

    // Custom Bulk Adjustments (per-student variable amounts via CSV)
    Route::get('/bulk-fee-adjustments/custom/template', [BulkFeeAdjustmentController::class, 'downloadCustomTemplate'])->name('bulk-fee-adjustments.custom.template');
    Route::post('/bulk-fee-adjustments/custom/upload', [BulkFeeAdjustmentController::class, 'uploadCustomAdjustments'])->name('bulk-fee-adjustments.custom.upload');
  });

  // Fees Dashboard & Payments
  Route::prefix('fees')->name('fees.')->group(function () {
    Route::middleware('can:view fees')->group(function () {
      Route::get('/', [FeesController::class, 'index'])->name('index');
      Route::get('/filter', [FeesController::class, 'ajaxFilter'])->name('ajaxFilter');
      Route::get('/all-past-payments', [FeesController::class, 'getAllPayments'])->name('all-past-payments');
      Route::post('/export', [FeesController::class, 'export'])->name('export');
      Route::get('/export-balances', [FeesController::class, 'exportBalances'])->name('export-balances');
    });

    Route::middleware('can:collect payments')->group(function () {
      Route::post('/apply-transaction', [FeesController::class, 'applyTransaction'])->name('applyTransaction');
      Route::get('/{studentId}/pay', [FeesController::class, 'payForm'])->name('payForm');
      Route::post('/{studentId}/pay', [FeesController::class, 'pay'])->name('pay');
    });

    // Fees Structure Sync (admin only)
    Route::middleware(['role:admin|setup_assistant', 'can:manage fees'])->prefix('structure-sync')->name('structure-sync.')->group(function () {
      Route::get('/', [FeesStructureSyncController::class, 'index'])->name('index');
      Route::post('/preview', [FeesStructureSyncController::class, 'preview'])->name('preview');
      Route::post('/sync', [FeesStructureSyncController::class, 'sync'])->name('sync');
      Route::post('/sync-group', [FeesStructureSyncController::class, 'syncGroup'])->name('sync-group');
      Route::post('/sync-all', [FeesStructureSyncController::class, 'syncAll'])->name('sync-all');
      Route::post('/student/{student}', [FeesStructureSyncController::class, 'syncStudent'])->name('sync-student');
      Route::get('/check', [FeesStructureSyncController::class, 'checkDiscrepancies'])->name('check');
    });
  });

  // Bulk Payment Upload
  Route::middleware('can:upload bulk payments')->group(function () {
    Route::post('/bulk-upload', [BulkFeePaymentController::class, 'store'])->name('fees.bulk-upload');
    Route::get('/bulk-upload/template', [BulkFeePaymentController::class, 'downloadTemplate'])->name('fees.bulk-upload.template');
  });

  // Payment Plans (admin/teacher only)
  Route::middleware(['role:admin|setup_assistant|teacher'])->group(function () {
    Route::middleware('can:view payment plans')->group(function () {
      Route::get('/payments/plans', [PaymentController::class, 'index'])->name('payments.plans.index');
      Route::get('/payments/plan', [PaymentController::class, 'showPlan'])->name('payments.plan');
      Route::get('/payments/plan/balance/{student_id}', [PaymentController::class, 'studentBalance'])->name('payments.plan.balance');
      Route::get('/payments/plan/{student_id}', [PaymentController::class, 'studentPlan'])->name('payments.plan.student');
    });

    Route::middleware('can:create payment plans')->group(function () {
      Route::post('/payments/plan', [PaymentController::class, 'createPlan'])->name('payments.plan.create');
    });
  });

  // ==================================================================
  // ACCOUNTING MODULE
  // ==================================================================
  Route::prefix('accounting')->name('accounting.')->middleware('can:view accounting')->group(function () {
    Route::get('/cash-receipts', [\App\Http\Controllers\accounting\CashReceiptsController::class, 'index'])->name('cash-receipts');
    Route::get('/cash-receipts/export', [\App\Http\Controllers\accounting\CashReceiptsController::class, 'export'])->name('cash-receipts.export');
    Route::get('/chart-of-accounts', [\App\Http\Controllers\accounting\ChartOfAccountsController::class, 'index'])->name('chart-of-accounts');
    Route::get('/journal', [\App\Http\Controllers\accounting\JournalController::class, 'index'])->name('journal');
    Route::get('/trial-balance', [\App\Http\Controllers\accounting\LedgerController::class, 'trialBalance'])->name('trial-balance');
    Route::get('/ledger', [\App\Http\Controllers\accounting\LedgerController::class, 'ledger'])->name('ledger');
    Route::get('/ledger/export', [\App\Http\Controllers\accounting\LedgerController::class, 'export'])->name('ledger.export');
    Route::get('/ledger/lines', [\App\Http\Controllers\accounting\LedgerController::class, 'lines'])->name('ledger.lines');
    Route::get('/setup', [\App\Http\Controllers\accounting\GlSetupController::class, 'show'])->name('gl-setup');
    Route::middleware('can:manage accounting')->group(function () {
      Route::post('/setup/start', [\App\Http\Controllers\accounting\GlSetupController::class, 'start'])->name('gl-setup.start');
      Route::post('/setup/preview', [\App\Http\Controllers\accounting\GlSetupController::class, 'preview'])->name('gl-setup.preview');
      Route::put('/setup/accounts', [\App\Http\Controllers\accounting\GlSetupController::class, 'updateAccounts'])->name('gl-setup.accounts');
      Route::post('/setup/post-now', [\App\Http\Controllers\accounting\GlSetupController::class, 'postNow'])->name('gl-setup.post-now');
    });
    Route::middleware('can:manage accounting')->group(function () {
      Route::get('/journal/create', [\App\Http\Controllers\accounting\JournalController::class, 'create'])->name('journal.create');
      Route::post('/journal', [\App\Http\Controllers\accounting\JournalController::class, 'store'])->name('journal.store');
      Route::get('/journal/{entry}/edit', [\App\Http\Controllers\accounting\JournalController::class, 'edit'])->whereNumber('entry')->name('journal.edit');
      Route::put('/journal/{entry}', [\App\Http\Controllers\accounting\JournalController::class, 'update'])->whereNumber('entry')->name('journal.update');
      Route::post('/journal/{entry}/post', [\App\Http\Controllers\accounting\JournalController::class, 'post'])->whereNumber('entry')->name('journal.post');
      Route::post('/journal/{entry}/reverse', [\App\Http\Controllers\accounting\JournalController::class, 'reverse'])->whereNumber('entry')->name('journal.reverse');
      Route::delete('/journal/{entry}', [\App\Http\Controllers\accounting\JournalController::class, 'destroy'])->whereNumber('entry')->name('journal.destroy');
    });
    Route::get('/journal/{entry}', [\App\Http\Controllers\accounting\JournalController::class, 'show'])->whereNumber('entry')->name('journal.show');
    Route::middleware('can:manage accounting')->group(function () {
      Route::post('/chart-of-accounts', [\App\Http\Controllers\accounting\ChartOfAccountsController::class, 'store'])->name('chart-of-accounts.store');
      Route::post('/chart-of-accounts/defaults', [\App\Http\Controllers\accounting\ChartOfAccountsController::class, 'installDefaults'])->name('chart-of-accounts.defaults');
      Route::put('/chart-of-accounts/{account}', [\App\Http\Controllers\accounting\ChartOfAccountsController::class, 'update'])->whereNumber('account')->name('chart-of-accounts.update');
      Route::patch('/chart-of-accounts/{account}/toggle', [\App\Http\Controllers\accounting\ChartOfAccountsController::class, 'toggle'])->whereNumber('account')->name('chart-of-accounts.toggle');
      Route::delete('/chart-of-accounts/{account}', [\App\Http\Controllers\accounting\ChartOfAccountsController::class, 'destroy'])->whereNumber('account')->name('chart-of-accounts.destroy');
    });
  });

  // ==================================================================
  // FEE REPORTS MODULE
  // ==================================================================
  Route::prefix('fee-reports')->name('fee-reports.')->middleware('can:view fees')->group(function () {
    // Fee Type Breakdown Report
    Route::get('/fee-type-breakdown', [ReportController::class, 'feeTypeBreakdown'])->name('fee-type-breakdown');
    Route::get('/fee-type-breakdown/export/{format}', [ReportController::class, 'exportFeeTypeBreakdown'])
      ->name('fee-type-breakdown.export')
      ->where('format', 'pdf|excel');

    // Aged Receivables Report
    Route::get('/aged-receivables', [ReportController::class, 'agedReceivables'])->name('aged-receivables');
    Route::get('/aged-receivables/export/{format}', [ReportController::class, 'exportAgedReceivables'])
      ->name('aged-receivables.export')
      ->where('format', 'pdf|excel');

    // Collection Summary Report
    Route::get('/collection-summary', [ReportController::class, 'collectionSummary'])->name('collection-summary');
    Route::get('/collection-summary/export/{format}', [ReportController::class, 'exportCollectionSummary'])
      ->name('collection-summary.export')
      ->where('format', 'pdf|excel');

    // API endpoints for dashboard widgets
    Route::get('/api/fee-type-summary', [ReportController::class, 'feeTypeSummaryApi'])->name('api.fee-type-summary');
    Route::get('/api/aged-receivables-summary', [ReportController::class, 'agedReceivablesSummaryApi'])->name('api.aged-receivables-summary');
  });

  // ==================================================================
  // FINANCIAL AID MODULE (Scholarships, Bursaries, Discounts)
  // ==================================================================
  Route::prefix('financial-aid')->name('financial-aid.')->group(function () {
    // Programs Management
    Route::prefix('programs')->name('programs.')->middleware('can:view financial aid')->group(function () {
      Route::get('/', [FinancialAidController::class, 'programsIndex'])->name('index');
      Route::post('/', [FinancialAidController::class, 'programsStore'])->name('store')->middleware('can:manage financial aid');
      Route::get('/{id}/edit', [FinancialAidController::class, 'programsEdit'])->name('edit')->middleware('can:manage financial aid');
      Route::put('/{id}', [FinancialAidController::class, 'programsUpdate'])->name('update')->middleware('can:manage financial aid');
      Route::delete('/{id}', [FinancialAidController::class, 'programsDestroy'])->name('destroy')->middleware('can:manage financial aid');
      Route::get('/{id}/details', [FinancialAidController::class, 'getProgramDetails'])->name('details');
      Route::get('/{id}/qualifying', [FinancialAidController::class, 'programsQualifying'])->name('qualifying');
      Route::post('/{id}/bulk-award', [FinancialAidController::class, 'programsBulkAward'])->name('bulk-award')->middleware('can:manage financial aid');
    });

    // Student Awards Management
    Route::get('/awards/draft-preview', [FinancialAidController::class, 'draftPreview'])->name('awards.draft-preview')->middleware('can:manage financial aid');
    Route::prefix('awards')->name('awards.')->group(function () {
      Route::middleware('can:view financial aid')->group(function () {
        Route::get('/', [FinancialAidController::class, 'awardsIndex'])->name('index');
        Route::get('/create', [FinancialAidController::class, 'awardsCreate'])->name('create');
        Route::get('/{id}', [FinancialAidController::class, 'awardsShow'])->name('show');
        Route::get('/search/students', [FinancialAidController::class, 'searchStudents'])->name('search-students');
      });

      Route::middleware('can:manage financial aid')->group(function () {
        Route::post('/', [FinancialAidController::class, 'awardsStore'])->name('store');
        Route::post('/{id}/approve', [FinancialAidController::class, 'awardsApprove'])->name('approve');
        Route::post('/{id}/activate', [FinancialAidController::class, 'awardsActivate'])->name('activate');
        Route::post('/{id}/suspend', [FinancialAidController::class, 'awardsSuspend'])->name('suspend');
        Route::post('/{id}/revoke', [FinancialAidController::class, 'awardsRevoke'])->name('revoke');
      });
    });

    // Disbursements
    Route::middleware('can:disburse financial aid')->group(function () {
      Route::post('/awards/{id}/disburse', [FinancialAidController::class, 'disburse'])->name('disburse');
      Route::post('/awards/{id}/apply-current-term', [FinancialAidController::class, 'applyToCurrentTerm'])->name('apply-current-term');
      Route::post('/disbursements/{id}/reverse', [FinancialAidController::class, 'reverseDisbursement'])->name('disbursements.reverse');
    });

    Route::get('/awards/{id}/current-term-preview', [FinancialAidController::class, 'currentTermPreview'])->name('current-term-preview')->middleware('can:view financial aid');

    // Student Summary API
    Route::get('/students/{id}/summary', [FinancialAidController::class, 'studentSummary'])
      ->name('student-summary')
      ->middleware('can:view financial aid');

    // Sponsors Management
    Route::prefix('sponsors')->name('sponsors.')->group(function () {
      Route::middleware('can:view financial aid')->group(function () {
        Route::get('/', [FinancialAidController::class, 'sponsorsIndex'])->name('index');
        Route::get('/{id}', [FinancialAidController::class, 'sponsorsShow'])->name('show');
        Route::get('/{id}/edit', [FinancialAidController::class, 'sponsorsEdit'])->name('edit');
        Route::get('/{id}/contributions', [FinancialAidController::class, 'getContributionHistory'])->name('contributions');
      });

      Route::middleware('can:manage financial aid')->group(function () {
        Route::post('/', [FinancialAidController::class, 'sponsorsStore'])->name('store');
        Route::put('/{id}', [FinancialAidController::class, 'sponsorsUpdate'])->name('update');
        Route::delete('/{id}', [FinancialAidController::class, 'sponsorsDestroy'])->name('destroy');
        Route::post('/{id}/commitment', [FinancialAidController::class, 'recordCommitment'])->name('commitment');
        Route::post('/{id}/payment', [FinancialAidController::class, 'recordSponsorPayment'])->name('payment');
      });
    });

    // Reports
    Route::prefix('reports')->name('reports.')->middleware('can:view financial aid')->group(function () {
      Route::get('/sponsor-utilization', [FinancialAidController::class, 'sponsorUtilizationReport'])->name('sponsor-utilization');
    });
  });

  // ==================================================================
  // INTERVENTIONS MODULE
  // ==================================================================
  Route::prefix('interventions')->name('interventions.')->group(function () {
    Route::middleware('can:view interventions')->group(function () {
      Route::get('/', [InterventionController::class, 'index'])->name('index');
      Route::get('/data', [InterventionController::class, 'getData'])->name('data');
      Route::get('/analytics', [InterventionController::class, 'getAnalytics'])->name('analytics');
      Route::get('/report', [InterventionController::class, 'generateReport'])->name('report');
      Route::get('/{id}', [InterventionController::class, 'show'])->name('show');
    });

    Route::middleware('can:edit interventions')->group(function () {
      Route::put('/{intervention}/progress', [StudentController::class, 'updateInterventionProgress'])->name('update-progress');
      Route::put('/{intervention}/status', [StudentController::class, 'changeInterventionStatus'])->name('change-status');
    });

    Route::middleware('can:complete interventions')->group(function () {
      Route::put('/{intervention}/complete', [StudentController::class, 'completeIntervention'])->name('complete');
    });
  });

  // Intervention API Routes (outside prefix)
  Route::middleware('can:view interventions')->group(function () {
    Route::get('/api/interventions/{intervention}', [StudentController::class, 'getInterventionDetails'])->name('api.interventions.details');
    Route::get('/api/interventions/dashboard/data', [StudentController::class, 'getInterventionsDashboard'])->name('api.interventions.dashboard');
  });

  // ==================================================================
  // USER MANAGEMENT MODULE
  // ==================================================================
  Route::prefix('users')->name('users.')->group(function () {
    Route::middleware('can:view users')->group(function () {
      Route::get('/', [UserController::class, 'index'])->name('index');
    });

    // Adding someone creates the account and emails a set-up link.
    Route::middleware('can:create users')->group(function () {
      Route::post('/', [UserController::class, 'store'])->name('store');
    });

    Route::middleware('can:invite users')->group(function () {
      Route::post('/{user}/resend-setup', [UserController::class, 'resendSetup'])->middleware('throttle:10,1')->name('resendSetup');
    });

    Route::middleware('can:edit users')->group(function () {
      Route::put('/{user}/update-role', [UserController::class, 'updateRole'])->name('updateRole');
    });

    Route::middleware('can:delete users')->group(function () {
      Route::delete('/{user}', [UserController::class, 'destroy'])->name('destroy');
    });

    Route::middleware('can:deactivate users')->group(function () {
      Route::patch('/{user}/deactivate', [UserController::class, 'deactivate'])->name('deactivate');
    });

    Route::middleware('can:reactivate users')->group(function () {
      Route::patch('/{user}/activate', [UserController::class, 'activate'])->name('activate');
    });
  });

  // ==================================================================
  // ROLES & PERMISSIONS MODULE
  // ==================================================================
  Route::prefix('roles')->name('roles.')->group(function () {
    Route::middleware('can:view roles')->group(function () {
      Route::get('/', [RolesController::class, 'index'])->name('index');
      Route::get('/{role}/edit', [RolesController::class, 'edit'])->name('edit');
    });

    Route::middleware('can:create roles')->group(function () {
      Route::post('/', [RolesController::class, 'store'])->name('store');
    });

    Route::middleware('can:edit roles')->group(function () {
      Route::put('/{role}', [RolesController::class, 'update'])->name('update');
    });

    Route::middleware('can:delete roles')->group(function () {
      Route::delete('/{role}', [RolesController::class, 'destroy'])->name('destroy');
    });

    Route::middleware('can:assign roles')->group(function () {
      Route::get('/users/{user}/roles', [RolesController::class, 'getUserRoles']);
      Route::put('/users/{user}/roles', [RolesController::class, 'updateUserRoles']);
    });
  });

  // Permissions View
  Route::middleware('can:view roles')->group(function () {
    Route::get('/permissions', [PermissionController::class, 'index'])->name('permissions.index');
  });

}); // End of main protected group

// ==================================================================
// SECURITY OFFICER (Separate from main group)
// ==================================================================
Route::middleware(['auth', 'security.officer'])->group(function () {
  Route::post('/assign-role/{user}', [SecurityOfficerController::class, 'assignRole'])->name('assign.role');
});

// ==================================================================
// AUDIT TRAIL (school users, Auth + 2FA required)
// ==================================================================
Route::middleware(['auth', '2fa', 'can:view activity logs'])->group(function () {
  Route::get('/audit-trail', [\App\Http\Controllers\AuditTrailController::class, 'index'])->name('audit-trail');
});

// ==================================================================
// SYSTEM LOGS & TERM JOBS (developers only; everyone else gets a 404)
// ==================================================================
Route::middleware(['auth', DeveloperAccess::class])->group(function () {
  Route::get('/logs', [LogResourceViewerController::class, 'index']);
  Route::get('/logs/show', [LogResourceViewerController::class, 'show']);

  Route::get('/maintenance/term-jobs', [MaintenanceController::class, 'termJobs'])->name('admin.maintenance.term-jobs');
  Route::post('/maintenance/clear-stale-jobs', [MaintenanceController::class, 'clearStaleJobs'])->name('admin.maintenance.clear-stale-jobs');
  Route::post('/maintenance/run-term-update', [MaintenanceController::class, 'runTermUpdate'])->name('admin.maintenance.run-term-update');
});

// ==================================================================
// DEVELOPER MONITORING DASHBOARD
// ==================================================================
Route::middleware(['auth', DeveloperAccess::class])
  ->prefix('developer-monitoring')
  ->name('developer.')
  ->group(function () {
    // Legacy dashboard (kept for backward compatibility)
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // New Command Center
    Route::get('/command-center', [CommandCenterController::class, 'index'])->name('command-center');

    Route::prefix('api')->name('api.')->group(function () {
      // Legacy endpoints
      Route::get('/system-health', [DashboardController::class, 'systemHealth'])->name('system.health');
      Route::get('/usage-analytics', [DashboardController::class, 'usageAnalytics'])->name('usage.analytics');
      Route::get('/financial-monitoring', [DashboardController::class, 'financialMonitoring'])->name('financial.monitoring');
      Route::get('/schools/inactive', [DashboardController::class, 'inactiveSchools'])->name('schools.inactive');
      Route::get('/errors/recent', [DashboardController::class, 'recentErrors'])->name('errors.recent');
      Route::get('/slow-queries', [DashboardController::class, 'slowQueries'])->name('slow.queries');
      Route::get('/failed-jobs', [DashboardController::class, 'failedJobs'])->name('failed.jobs');

      // Command Center endpoints
      Route::get('/metrics', [CommandCenterController::class, 'metrics'])->name('metrics');
      Route::get('/log-files', [CommandCenterController::class, 'logFiles'])->name('log.files');
      Route::get('/log-entries', [CommandCenterController::class, 'logEntries'])->name('log.entries');
      Route::get('/detailed-analytics', [CommandCenterController::class, 'detailedAnalytics'])->name('detailed.analytics');
      Route::post('/retry-job', [CommandCenterController::class, 'retryJob'])->name('retry.job');
      Route::post('/delete-job', [CommandCenterController::class, 'deleteJob'])->name('delete.job');
      Route::post('/clear-cache', [CommandCenterController::class, 'clearCache'])->name('clear.cache');
    });
  });

