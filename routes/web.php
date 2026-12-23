<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    return view('welcome');
})->name('home');

// Public share page for parents/students (timetable + upcoming homework by due_date)
Route::get('p/{code}', [\App\Http\Controllers\Public\ClassPortalController::class, 'show'])
    ->name('public.class.portal');

// Học sinh làm bài tập trực tuyến (xác thực bằng mã cá nhân)
Route::prefix('p/{code}/bai-tap/{exercise}')->name('public.exercise.')->group(function () {
    Route::get('/', [\App\Http\Controllers\Public\ExercisePortalController::class, 'show'])->name('show');
    Route::get('hinh/{question}', [\App\Http\Controllers\Public\ExercisePortalController::class, 'questionImage'])->name('question-image');
    Route::post('ma-hoc-sinh', [\App\Http\Controllers\Public\ExercisePortalController::class, 'identify'])
        ->middleware('throttle:10,1')
        ->name('identify');
    Route::post('ma-pin', [\App\Http\Controllers\Public\ExercisePortalController::class, 'pin'])
        ->middleware('throttle:20,1')
        ->name('pin');
    Route::post('doi-hoc-sinh', [\App\Http\Controllers\Public\ExercisePortalController::class, 'forget'])->name('forget');
    Route::post('nop-bai', [\App\Http\Controllers\Public\ExercisePortalController::class, 'submit'])
        ->middleware('throttle:20,1')
        ->name('submit');
});

// Auth routes
Route::get('login', [\App\Http\Controllers\Auth\LoginController::class, 'showLoginForm'])->name('login');
Route::post('login', [\App\Http\Controllers\Auth\LoginController::class, 'login']);
Route::post('logout', [\App\Http\Controllers\Auth\LoginController::class, 'logout'])->name('logout');

Route::prefix('admin')->name('admin.')->middleware('auth')->group(function () {
    Route::get('dashboard', [\App\Http\Controllers\Admin\DashboardController::class, 'index'])->name('dashboard');
    Route::get('dashboard/class-homework', [\App\Http\Controllers\Admin\DashboardController::class, 'classHomework'])->name('dashboard.class-homework');
    Route::resource('classes', \App\Http\Controllers\Admin\ClassController::class);
    Route::resource('subjects', \App\Http\Controllers\Admin\SubjectController::class);
    Route::resource('roles', \App\Http\Controllers\Admin\RoleController::class);
    Route::resource('permissions', \App\Http\Controllers\Admin\PermissionController::class);
    Route::resource('users', \App\Http\Controllers\Admin\UserController::class);
    Route::get('activity-logs', [\App\Http\Controllers\Admin\ActivityLogController::class, 'index'])->name('activity-logs.index');
});

Route::prefix('teacher')->name('teacher.')->middleware('auth')->group(function () {
    Route::get('timetables', [\App\Http\Controllers\Teacher\TimetableController::class, 'index'])->name('timetables.index');
    Route::get('timetables/{class}/create', [\App\Http\Controllers\Teacher\TimetableController::class, 'create'])->name('timetables.create');
    Route::post('timetables/{class}', [\App\Http\Controllers\Teacher\TimetableController::class, 'store'])->name('timetables.store');
    Route::post('timetables/{class}/import-image', [\App\Http\Controllers\Teacher\AITimetableController::class, 'parseImage'])->name('timetables.import-image');
    
    Route::get('daily-homework', [\App\Http\Controllers\Teacher\DailyHomeworkController::class, 'index'])->name('daily-homework.index');
    Route::get('daily-homework/list', [\App\Http\Controllers\Teacher\DailyHomeworkController::class, 'list'])->name('daily-homework.list');
    Route::get('daily-homework/get', [\App\Http\Controllers\Teacher\DailyHomeworkController::class, 'getHomework'])->name('daily-homework.get');
    Route::get('daily-homework/zalo-message', [\App\Http\Controllers\Teacher\DailyHomeworkController::class, 'getZaloMessage'])->name('daily-homework.zalo-message');
    Route::get('daily-homework/create', [\App\Http\Controllers\Teacher\DailyHomeworkController::class, 'create'])->name('daily-homework.create');
    Route::post('daily-homework', [\App\Http\Controllers\Teacher\DailyHomeworkController::class, 'store'])->name('daily-homework.store');
    Route::get('daily-homework/{homework}/edit', [\App\Http\Controllers\Teacher\DailyHomeworkController::class, 'edit'])->name('daily-homework.edit');
    Route::put('daily-homework/{homework}', [\App\Http\Controllers\Teacher\DailyHomeworkController::class, 'update'])->name('daily-homework.update');
    Route::delete('daily-homework/{homework}', [\App\Http\Controllers\Teacher\DailyHomeworkController::class, 'destroy'])->name('daily-homework.destroy');
    
    Route::get('class-monitor', [\App\Http\Controllers\Teacher\ClassMonitorController::class, 'index'])->name('class-monitor.index');
    Route::get('class-monitor/create', [\App\Http\Controllers\Teacher\ClassMonitorController::class, 'create'])->name('class-monitor.create');
    Route::post('class-monitor', [\App\Http\Controllers\Teacher\ClassMonitorController::class, 'store'])->name('class-monitor.store');
    Route::delete('class-monitor/{classMonitor}', [\App\Http\Controllers\Teacher\ClassMonitorController::class, 'destroy'])->name('class-monitor.destroy');

    // Danh sách học sinh + mã làm bài
    Route::get('students', [\App\Http\Controllers\Teacher\StudentController::class, 'index'])->name('students.index');
    Route::post('students', [\App\Http\Controllers\Teacher\StudentController::class, 'store'])->name('students.store');
    Route::put('students/{student}', [\App\Http\Controllers\Teacher\StudentController::class, 'update'])->name('students.update');
    Route::post('students/{student}/reset-code', [\App\Http\Controllers\Teacher\StudentController::class, 'resetCode'])->name('students.reset-code');
    Route::post('students/{student}/reset-pin', [\App\Http\Controllers\Teacher\StudentController::class, 'resetPin'])->name('students.reset-pin');
    Route::delete('students/{student}', [\App\Http\Controllers\Teacher\StudentController::class, 'destroy'])->name('students.destroy');

    // Bài tập trực tuyến (quét đề bằng AI)
    Route::get('exercises', [\App\Http\Controllers\Teacher\ExerciseController::class, 'index'])->name('exercises.index');
    Route::get('exercises/create', [\App\Http\Controllers\Teacher\ExerciseController::class, 'create'])->name('exercises.create');
    Route::post('exercises/scan', [\App\Http\Controllers\Teacher\ExerciseController::class, 'scan'])
        ->middleware('throttle:15,1')
        ->name('exercises.scan');
    Route::post('exercises', [\App\Http\Controllers\Teacher\ExerciseController::class, 'store'])->name('exercises.store');
    Route::get('exercises/{exercise}/edit', [\App\Http\Controllers\Teacher\ExerciseController::class, 'edit'])->name('exercises.edit');
    Route::put('exercises/{exercise}', [\App\Http\Controllers\Teacher\ExerciseController::class, 'update'])->name('exercises.update');
    Route::patch('exercises/{exercise}/status', [\App\Http\Controllers\Teacher\ExerciseController::class, 'updateStatus'])->name('exercises.status');
    Route::delete('exercises/{exercise}', [\App\Http\Controllers\Teacher\ExerciseController::class, 'destroy'])->name('exercises.destroy');
    Route::get('exercises/{exercise}/results', [\App\Http\Controllers\Teacher\ExerciseController::class, 'results'])->name('exercises.results');
    Route::delete('exercises/{exercise}/submissions/{submission}', [\App\Http\Controllers\Teacher\ExerciseController::class, 'resetSubmission'])->name('exercises.submissions.reset');

    Route::post('ai-homework/parse', [\App\Http\Controllers\Teacher\AIHomeworkController::class, 'parse'])->name('ai-homework.parse');
});
