<?php

use App\Http\Controllers\Api\AcademicController;
use App\Http\Controllers\Api\AdminAcademicController;
use App\Http\Controllers\Api\AdminDashboardController;
use App\Http\Controllers\Api\AdminLeaveRequestController;
use App\Http\Controllers\Api\AdminMasterController;
use App\Http\Controllers\Api\AdminThesisDefenseController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CourseRegistrationController;
use App\Http\Controllers\Api\KrsChangeController;
use App\Http\Controllers\Api\LecturerAttendanceController;
use App\Http\Controllers\Api\LecturerClassController;
use App\Http\Controllers\Api\LecturerGradeController;
use App\Http\Controllers\Api\LecturerKrsController;
use App\Http\Controllers\Api\LecturerThesisController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\StudentDashboardController;
use App\Http\Controllers\Api\StudentLeaveRequestController;
use App\Http\Controllers\Api\StudentThesisController;
use App\Http\Controllers\Api\StudentTranscriptController;
use App\Http\Middleware\EnsureAcademicAdmin;
use App\Http\Middleware\EnsureAcademicUser;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
Route::post('/logout', [AuthController::class, 'logout']);

Route::middleware(EnsureAcademicUser::class)->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::get('/profile', [ProfileController::class, 'show']);
    Route::patch('/profile', [ProfileController::class, 'update']);
    Route::put('/profile/password', [ProfileController::class, 'updatePassword']);
    Route::get('/dashboard', StudentDashboardController::class);
    Route::get('/transcript', [StudentTranscriptController::class, 'index']);
    Route::get('/krs/options', [CourseRegistrationController::class, 'options']);
    Route::get('/krs/review', [LecturerKrsController::class, 'pending']);
    Route::post('/krs/{krsId}/review', [LecturerKrsController::class, 'review']);
    Route::get('/kprs', [KrsChangeController::class, 'studentIndex']);
    Route::post('/kprs', [KrsChangeController::class, 'studentStore']);
    Route::get('/resources', [AcademicController::class, 'resources']);
    Route::get('/records/{resource}', [AcademicController::class, 'records']);
    Route::post('/krs', [CourseRegistrationController::class, 'submit']);
    Route::get('/leave-requests', [StudentLeaveRequestController::class, 'index']);
    Route::post('/leave-requests', [StudentLeaveRequestController::class, 'store']);
    Route::get('/thesis/options', [StudentThesisController::class, 'options']);
    Route::post('/thesis', [StudentThesisController::class, 'store']);

    Route::middleware(EnsureAcademicAdmin::class)->prefix('/admin')->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'dashboard']);
        Route::get('/accounts', [AdminDashboardController::class, 'accounts']);
        Route::post('/accounts', [AdminMasterController::class, 'createAccount']);
        Route::patch('/accounts/{userId}', [AdminDashboardController::class, 'updateAccount']);
        Route::get('/academic-data', [AdminAcademicController::class, 'academicData']);
        Route::post('/academic-years', [AdminAcademicController::class, 'createAcademicYear']);
        Route::post('/academic-years/{yearId}/activate', [AdminAcademicController::class, 'activateAcademicYear']);
        Route::post('/courses', [AdminMasterController::class, 'createCourse']);
        Route::post('/rooms', [AdminMasterController::class, 'createRoom']);
        Route::post('/classes', [AdminAcademicController::class, 'createClass']);
        Route::get('/invoices', [AdminMasterController::class, 'invoices']);
        Route::post('/invoices', [AdminMasterController::class, 'createInvoice']);
        Route::get('/thesis-defenses', [AdminThesisDefenseController::class, 'index']);
        Route::post('/thesis-defenses', [AdminThesisDefenseController::class, 'upsert']);
        Route::get('/leave-requests', [AdminLeaveRequestController::class, 'leaveRequests']);
        Route::post('/leave-requests/{leaveId}/review', [AdminLeaveRequestController::class, 'reviewLeaveRequest']);
    });

    Route::prefix('/dosen')->group(function () {
        Route::get('/kprs', [KrsChangeController::class, 'lecturerPending']);
        Route::post('/kprs/{kprsId}/review', [KrsChangeController::class, 'lecturerReview']);
        Route::get('/classes', [LecturerClassController::class, 'classes']);
        Route::post('/classes/{classId}/meetings', [LecturerAttendanceController::class, 'createMeeting']);
        Route::put('/meetings/{meetingId}/attendance', [LecturerAttendanceController::class, 'saveAttendance']);
        Route::put('/grades/{detailId}', [LecturerGradeController::class, 'saveGrade']);
        Route::get('/thesis', [LecturerThesisController::class, 'thesis']);
        Route::post('/thesis/{projectId}/consultations', [LecturerThesisController::class, 'addConsultation']);
        Route::patch('/thesis/{projectId}/status', [LecturerThesisController::class, 'updateStatus']);
        Route::patch('/thesis/{projectId}/defense', [LecturerThesisController::class, 'updateDefense']);
    });
});
