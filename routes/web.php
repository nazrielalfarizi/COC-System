<?php

use App\Http\Controllers\ApprovalController;
use App\Http\Controllers\ArchiveController;
use App\Http\Controllers\AssignmentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\MonitoringController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TemplateController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'show'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Dokumen CoC (Admin: semua; Staff: miliknya; CVE/AWO: yang ditugaskan)
    Route::get('/dokumen', [DocumentController::class, 'index'])->name('documents.index');
    Route::get('/dokumen/baru', [DocumentController::class, 'create'])->name('documents.create');
    Route::post('/dokumen', [DocumentController::class, 'store'])->name('documents.store');
    Route::get('/dokumen/{document}', [DocumentController::class, 'show'])->name('documents.show');
    Route::get('/dokumen/{document}/edit', [DocumentController::class, 'edit'])->name('documents.edit');
    Route::put('/dokumen/{document}', [DocumentController::class, 'update'])->name('documents.update');
    Route::get('/dokumen/{document}/isi', [DocumentController::class, 'fill'])->name('documents.fill');
    Route::post('/dokumen/{document}/isi', [DocumentController::class, 'saveAnswers'])->name('documents.save');
    Route::post('/dokumen/{document}/kirim', [DocumentController::class, 'submit'])->name('documents.submit');
    Route::post('/dokumen/{document}/ajukan', [DocumentController::class, 'requestApproval'])->name('documents.request-approval');
    Route::post('/dokumen/{document}/tutup', [DocumentController::class, 'close'])->name('documents.close'); // khusus Mgr, dicek di controller
    Route::get('/dokumen/{document}/pdf', [DocumentController::class, 'pdf'])->name('documents.pdf');

    // Penugasan: Spv/Mgr untuk semua dokumen, Staff untuk dokumen yang ia buat atau ia terlibat (dicek di controller)
    Route::get('/penugasan', [AssignmentController::class, 'index'])->name('assignments.index');
    Route::get('/penugasan/{document}', [AssignmentController::class, 'edit'])->name('assignments.edit');
    Route::put('/penugasan/{document}', [AssignmentController::class, 'update'])->name('assignments.update');

    // User
    Route::get('/tugas-saya', [TaskController::class, 'index'])->name('tasks.index');
    Route::get('/persetujuan', [ApprovalController::class, 'index'])->name('approvals.index');
    Route::post('/persetujuan/{document}', [ApprovalController::class, 'act'])->name('approvals.act');

    // Notifikasi
    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifikasi/{notification}', [NotificationController::class, 'open'])->name('notifications.open');
    Route::post('/notifikasi/baca-semua', [NotificationController::class, 'readAll'])->name('notifications.read-all');

    // Mgr
    Route::middleware('manager')->group(function () {
        Route::get('/pengaturan', [SettingController::class, 'edit'])->name('settings.edit');
        Route::put('/pengaturan', [SettingController::class, 'update'])->name('settings.update');
    });

    // Admin
    Route::middleware('admin')->group(function () {
        Route::get('/monitoring', [MonitoringController::class, 'index'])->name('monitoring.index');

        Route::get('/arsip', [ArchiveController::class, 'index'])->name('archives.index');
        Route::get('/arsip/{archive}/unduh', [ArchiveController::class, 'download'])->name('archives.download');

        Route::get('/form', [TemplateController::class, 'index'])->name('templates.index');
        Route::get('/form/{template}', [TemplateController::class, 'show'])->name('templates.show');
        Route::get('/form/{template}/pratinjau', [TemplateController::class, 'preview'])->name('templates.preview');
        Route::post('/form/{template}/versi-baru', [TemplateController::class, 'newVersion'])->name('templates.new-version');
        Route::post('/form/{template}/publikasi', [TemplateController::class, 'publish'])->name('templates.publish');
        Route::post('/form/{template}/kriteria/{criterion}/impor', [TemplateController::class, 'import'])->name('templates.import');
        Route::post('/form/{template}/kriteria/{criterion}/pertanyaan', [TemplateController::class, 'storeQuestion'])->name('questions.store');
        Route::put('/pertanyaan/{question}', [TemplateController::class, 'updateQuestion'])->name('questions.update');
        Route::post('/pertanyaan/{question}/geser/{dir}', [TemplateController::class, 'moveQuestion'])->name('questions.move');
        Route::post('/pertanyaan/{question}/toggle', [TemplateController::class, 'toggleQuestion'])->name('questions.toggle');

        Route::get('/pengguna', [UserController::class, 'index'])->name('users.index');
        Route::get('/pengguna/baru', [UserController::class, 'create'])->name('users.create');
        Route::post('/pengguna', [UserController::class, 'store'])->name('users.store');
        Route::get('/pengguna/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('/pengguna/{user}', [UserController::class, 'update'])->name('users.update');
    });
});
