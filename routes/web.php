<?php

use App\Modules\Attendance\Http\Controllers\AttendanceController;
use App\Modules\Attendance\Http\Controllers\AttendanceCorrectionController;
use App\Modules\Attendance\Http\Controllers\AttendanceMonitoringController;
use App\Modules\Attendance\Http\Controllers\AttendancePermitController;
use App\Modules\Auth\Http\Controllers\ActivationController;
use App\Modules\Auth\Http\Controllers\LoginController;
use App\Modules\Auth\Http\Controllers\LogoutController;
use App\Modules\Authorization\Http\Controllers\AdminActivationController;
use App\Modules\Authorization\Http\Controllers\AdminDashboardController;
use App\Modules\Authorization\Http\Controllers\AdminUserController;
use App\Modules\Authorization\Http\Controllers\HomeroomStudentController;
use App\Modules\Authorization\Http\Controllers\StudentProfileController;
use App\Modules\Companies\Http\Controllers\CompanyController;
use App\Modules\Companies\Http\Controllers\CompanyScheduleController;
use App\Modules\Feedback\Http\Controllers\AdminFeedbackController;
use App\Modules\Feedback\Http\Controllers\StudentFeedbackController;
use App\Modules\Journal\Http\Controllers\JournalMonitoringController;
use App\Modules\Journal\Http\Controllers\StudentJournalController;
use App\Modules\Placements\Http\Controllers\StudentPlacementController;
use App\Modules\Placements\Http\Controllers\StudentSupervisorController;
use App\Modules\Reports\Http\Controllers\ReportController;
use App\Modules\Students\Http\Controllers\AcademicClassController;
use App\Modules\Students\Http\Controllers\SchoolAdvisorController;
use App\Modules\Students\Http\Controllers\StudentController;
use App\Modules\Students\Http\Controllers\StudentImportController;
use App\Modules\Students\Http\Controllers\StudentPortalController;
use App\Modules\Students\Http\Controllers\StudentScheduleController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->get('/', function () {
    return view('welcome');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
    Route::get('/activate/{token?}', [ActivationController::class, 'create'])->name('activation.create');
    Route::post('/activate/verify', [ActivationController::class, 'verify'])
        ->middleware('throttle:5,1')
        ->name('activation.verify');
    Route::get('/activate-password', [ActivationController::class, 'password'])->name('activation.password');
    Route::post('/activate-password', [ActivationController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('activation.store');
});

Route::post('/logout', [LogoutController::class, 'store'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'active', 'role:admin'])->prefix('admin')->group(function () {
    Route::get('/', AdminDashboardController::class)->name('admin.dashboard');
    Route::get('/users', [AdminUserController::class, 'index'])->name('admin.users.index');
    Route::prefix('feedback')->name('admin.feedback.')->group(function () {
        Route::get('/', [AdminFeedbackController::class, 'index'])->name('index');
        Route::get('/{feedback}', [AdminFeedbackController::class, 'show'])->whereNumber('feedback')->name('show');
        Route::patch('/{feedback}/status', [AdminFeedbackController::class, 'updateStatus'])
            ->whereNumber('feedback')
            ->name('status.update');
    });
    Route::get('/activations', [AdminActivationController::class, 'index'])->name('admin.activations.index');
    Route::post('/activations/bulk', [AdminActivationController::class, 'issueMissing'])
        ->middleware('throttle:10,1')
        ->name('admin.activations.bulk');
    Route::post('/activations/{user}', [AdminActivationController::class, 'issue'])
        ->whereNumber('user')
        ->middleware('throttle:10,1')
        ->name('admin.activations.issue');
    Route::delete('/activations/{user}', [AdminActivationController::class, 'revoke'])
        ->whereNumber('user')
        ->middleware('throttle:10,1')
        ->name('admin.activations.revoke');

    Route::resource('students', StudentController::class)->names(['show' => 'admin.students.show']);
    Route::get('/students/{student}/schedule', [StudentScheduleController::class, 'edit'])->name('students.schedule.edit');
    Route::put('/students/{student}/schedule', [StudentScheduleController::class, 'update'])->name('students.schedule.update');
    Route::delete('/students/{student}/schedule', [StudentScheduleController::class, 'destroy'])->name('students.schedule.destroy');
    Route::get('/school-advisors', [SchoolAdvisorController::class, 'index'])->name('school-advisors.index');
    Route::get('/school-advisors/{schoolAdvisor}', [SchoolAdvisorController::class, 'show'])->name('school-advisors.show');
    Route::get('/student-import', [StudentImportController::class, 'create'])->name('students.import.create');
    Route::post('/student-import', [StudentImportController::class, 'store'])->name('students.import.store');
    Route::get('/student-import/template', [StudentImportController::class, 'template'])->name('students.import.template');
    Route::resource('classes', AcademicClassController::class)->except(['show']);
    Route::resource('companies', CompanyController::class);
    Route::get('/companies/{company}/schedule', [CompanyScheduleController::class, 'edit'])->name('companies.schedule.edit');
    Route::put('/companies/{company}/schedule', [CompanyScheduleController::class, 'update'])->name('companies.schedule.update');
    Route::delete('/companies/{company}/schedule', [CompanyScheduleController::class, 'destroy'])->name('companies.schedule.destroy');
    Route::resource('placements', StudentPlacementController::class);

    Route::prefix('reports')->name('admin.reports.')->group(function () {
        Route::get('/', [ReportController::class, 'index'])->name('index');
        Route::prefix('individual')->name('individual.')->group(function () {
            Route::get('/', [ReportController::class, 'individualIndex'])->name('index');
            Route::get('/{student}', [ReportController::class, 'individualShow'])->whereNumber('student')->name('show');
            Route::get('/{student}/excel', [ReportController::class, 'individualExcel'])->whereNumber('student')->name('excel');
            Route::get('/{student}/pdf', [ReportController::class, 'individualPdf'])->whereNumber('student')->name('pdf');
        });
        Route::prefix('recap')->name('recap.')->group(function () {
            Route::get('/', [ReportController::class, 'recapIndex'])->name('index');
            Route::get('/excel', [ReportController::class, 'recapExcel'])->name('excel');
            Route::get('/pdf', [ReportController::class, 'recapPdf'])->name('pdf');
        });
    });
});

Route::middleware(['auth', 'active', 'role:wali_kelas'])->prefix('wali-kelas')->group(function () {
    Route::get('/students', [HomeroomStudentController::class, 'index'])->name('homeroom.students.index');
});

Route::middleware(['auth', 'active', 'role:admin,wali_kelas'])->prefix('monitoring')->name('monitoring.')->group(function () {
    Route::get('/journals', [JournalMonitoringController::class, 'index'])->name('journals.index');
    Route::post('/journals/{journal}/approve', [JournalMonitoringController::class, 'approve'])->name('journals.approve');
    Route::post('/journals/{journal}/request-revision', [JournalMonitoringController::class, 'requestRevision'])->name('journals.request-revision');
    Route::get('/journals/{journal}', [JournalMonitoringController::class, 'show'])->name('journals.show');
    Route::get('/journals/{journal}/photo', [JournalMonitoringController::class, 'photo'])->name('journals.photo');
    Route::get('/attendance', [AttendanceMonitoringController::class, 'index'])->name('attendance.index');
    Route::get('/attendance/permit-requests/{permit}/evidence', [AttendancePermitController::class, 'evidence'])->whereNumber('permit')->name('attendance.permits.evidence');
    Route::post('/attendance/permit-requests/{permit}/review', [AttendancePermitController::class, 'review'])->whereNumber('permit')->name('attendance.permits.review');
    Route::get('/attendance/{attendance}', [AttendanceMonitoringController::class, 'show'])->whereNumber('attendance')->name('attendance.show');
    Route::get('/attendance/correction-requests', [AttendanceCorrectionController::class, 'index'])->name('attendance.corrections.index');
    Route::get('/attendance/correction-requests/{correction}', [AttendanceCorrectionController::class, 'show'])->whereNumber('correction')->name('attendance.corrections.show');
    Route::post('/attendance/correction-requests/{correction}/approve', [AttendanceCorrectionController::class, 'approve'])->whereNumber('correction')->name('attendance.corrections.approve');
    Route::post('/attendance/correction-requests/{correction}/reject', [AttendanceCorrectionController::class, 'reject'])->whereNumber('correction')->name('attendance.corrections.reject');
    Route::get('/attendance/{attendance}/correction-requests/create', [AttendanceCorrectionController::class, 'create'])->whereNumber('attendance')->name('attendance.corrections.create');
    Route::post('/attendance/{attendance}/correction-requests', [AttendanceCorrectionController::class, 'store'])->whereNumber('attendance')->name('attendance.corrections.store');
    Route::get('/attendance/{attendance}/audit-events', [AttendanceCorrectionController::class, 'audit'])->whereNumber('attendance')->name('attendance.audit');
});

Route::middleware(['auth', 'active', 'role:siswa'])->get('/profile', fn () => redirect()->route('student.dashboard'));
Route::middleware(['auth', 'active', 'role:siswa'])->prefix('student')->name('student.')->group(function () {
    Route::get('/feedback', [StudentFeedbackController::class, 'index'])->name('feedback.index');
    Route::post('/feedback', [StudentFeedbackController::class, 'store'])->name('feedback.store');
    Route::resource('journals', StudentJournalController::class)->except(['destroy'])->names('journals');
    Route::post('/journals/{journal}/submit', [StudentJournalController::class, 'submit'])->name('journals.submit');
    Route::get('/journals/{journal}/photo', [StudentJournalController::class, 'photo'])->name('journals.photo');
    Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance.index');
    Route::post('/attendance/permit-requests', [AttendancePermitController::class, 'store'])->name('attendance.permits.store');
    Route::get('/attendance/permit-requests/{permit}/evidence', [AttendancePermitController::class, 'evidence'])->whereNumber('permit')->name('attendance.permits.evidence');
    Route::post('/attendance/check-in', [AttendanceController::class, 'checkIn'])->name('attendance.check-in');
    Route::post('/attendance/check-out', [AttendanceController::class, 'checkOut'])->name('attendance.check-out');
    Route::get('/attendance/correction-requests', [AttendanceCorrectionController::class, 'index'])->name('attendance.corrections.index');
    Route::get('/attendance/correction-requests/{correction}', [AttendanceCorrectionController::class, 'show'])->whereNumber('correction')->name('attendance.corrections.show');
    Route::get('/attendance/{attendance}/correction-requests/create', [AttendanceCorrectionController::class, 'create'])->whereNumber('attendance')->name('attendance.corrections.create');
    Route::post('/attendance/{attendance}/correction-requests', [AttendanceCorrectionController::class, 'store'])->whereNumber('attendance')->name('attendance.corrections.store');
    Route::get('/attendance/{attendance}/audit-events', [AttendanceCorrectionController::class, 'audit'])->whereNumber('attendance')->name('attendance.audit');
    Route::get('/dashboard', [StudentPortalController::class, 'dashboard'])->name('dashboard');
    Route::get('/profile', [StudentPortalController::class, 'profile'])->name('profile');
    Route::put('/profile', [StudentPortalController::class, 'updateProfile'])->name('profile.update');
    Route::put('/profile/password', [StudentPortalController::class, 'updatePassword'])->name('profile.password.update');
    Route::get('/pkl', [StudentPortalController::class, 'pkl'])->name('pkl');
    Route::get('/supervisor', [StudentSupervisorController::class, 'edit'])->name('supervisor.edit');
    Route::put('/supervisor', [StudentSupervisorController::class, 'update'])->name('supervisor.update');
});
Route::middleware(['auth', 'active'])->get('/students/{student}', [StudentProfileController::class, 'showByUser'])
    ->name('students.show');
