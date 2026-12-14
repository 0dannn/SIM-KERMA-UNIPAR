<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\SimkermaController;
use App\Http\Controllers\AuthController;

// Rute Portal Publik & Homepage (Statistik, Ringkasan, & Login Akses)
Route::get('/', [HomeController::class, 'index'])->name('home');

// Rute Autentikasi Pengguna
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::match(['get', 'post'], '/logout', [AuthController::class, 'logout'])->name('logout');

// Rute Utama Aplikasi Internal KERMA UNIPAR & Verifikasi (Wajib Login Internal)
Route::middleware('auth')->group(function () {
    Route::get('/simkerma', [SimkermaController::class, 'index'])->name('simkerma.index');
    Route::get('/dashboard', fn() => redirect()->route('simkerma.index', ['menu' => 1]))->name('dashboard');

    // Rute Aksi Formulir dan FSM
    Route::post('/simkerma/change-role', [SimkermaController::class, 'changeRole'])->name('simkerma.change-role');
    Route::post('/simkerma/select-doc', [SimkermaController::class, 'selectDocument'])->name('simkerma.select-doc');
    Route::post('/simkerma/store-jalur1', [SimkermaController::class, 'storeJalur1'])->name('simkerma.store-jalur1');
    Route::post('/simkerma/store-jalur2', [SimkermaController::class, 'storeJalur2'])->name('simkerma.store-jalur2');
    Route::post('/simkerma/store-legacy', [SimkermaController::class, 'storeLegacy'])->name('simkerma.store-legacy');
    Route::post('/simkerma/renew-draft', [SimkermaController::class, 'renewDraft'])->name('simkerma.renew-draft');
    Route::post('/simkerma/cancel-addendum', [SimkermaController::class, 'cancelAddendum'])->name('simkerma.cancel-addendum');
    Route::post('/simkerma/transition', [SimkermaController::class, 'transition'])->name('simkerma.transition');
    Route::post('/simkerma/reset-draft', [SimkermaController::class, 'resetDraft'])->name('simkerma.reset-draft');
    Route::post('/simkerma/delete-draft', [SimkermaController::class, 'deleteDraft'])->name('simkerma.delete-draft');
    Route::post('/simkerma/reset-all-documents', [SimkermaController::class, 'resetAllDocuments'])->name('simkerma.reset-all-documents');
    Route::post('/simkerma/store-activity', [SimkermaController::class, 'storeActivity'])->name('simkerma.store-activity');
    Route::post('/simkerma/update-activity', [SimkermaController::class, 'updateActivity'])->name('simkerma.update-activity');
    Route::post('/simkerma/upload-activity-evidences', [SimkermaController::class, 'uploadActivityEvidences'])->name('simkerma.upload-activity-evidences');
    Route::post('/simkerma/delete-activity-evidence', [SimkermaController::class, 'deleteActivityEvidence'])->name('simkerma.delete-activity-evidence');
    Route::post('/simkerma/delete-activity', [SimkermaController::class, 'deleteActivity'])->name('simkerma.delete-activity');
    Route::post('/simkerma/store-evaluation', [SimkermaController::class, 'storeEvaluation'])->name('simkerma.store-evaluation');
    Route::post('/simkerma/update-evaluation', [SimkermaController::class, 'updateEvaluation'])->name('simkerma.update-evaluation');
    Route::post('/simkerma/delete-evaluation', [SimkermaController::class, 'deleteEvaluation'])->name('simkerma.delete-evaluation');
    Route::get('/simkerma/export-evaluations', [SimkermaController::class, 'exportEvaluationsCsv'])->name('simkerma.export-evaluations');
    Route::post('/simkerma/send-reminder', [SimkermaController::class, 'sendPartnerReminder'])->name('simkerma.send-reminder');
    Route::post('/simkerma/store-partner', [SimkermaController::class, 'storePartner'])->name('simkerma.store-partner');
    Route::post('/simkerma/update-partner', [SimkermaController::class, 'updatePartner'])->name('simkerma.update-partner');
    Route::post('/simkerma/delete-partner', [SimkermaController::class, 'deletePartner'])->name('simkerma.delete-partner');
    Route::post('/simkerma/update-document', [SimkermaController::class, 'updateDocument'])->name('simkerma.update-document');
    Route::post('/simkerma/upload-document-file', [SimkermaController::class, 'uploadDocumentFile'])->name('simkerma.upload-document-file');
    Route::post('/simkerma/delete-attachment', [SimkermaController::class, 'deleteDocumentAttachment'])->name('simkerma.delete-attachment');

    // Rute Notifikasi Sistem
    Route::post('/simkerma/notifications/mark-read/{id?}', [SimkermaController::class, 'markNotificationAsRead'])->name('simkerma.notifications.mark-read');
    Route::post('/simkerma/notifications/mark-all-read', [SimkermaController::class, 'markAllNotificationsAsRead'])->name('simkerma.notifications.mark-all-read');

    // Rute Menu 8 (Pusat Template Naskah & Panduan SOP)
    Route::post('/simkerma/templates/store', [SimkermaController::class, 'storeTemplate'])->name('simkerma.templates.store');
    Route::get('/simkerma/templates/{id}/download', [SimkermaController::class, 'downloadTemplate'])->name('simkerma.templates.download');
    Route::post('/simkerma/templates/delete', [SimkermaController::class, 'deleteTemplate'])->name('simkerma.templates.delete');

    // Rute Menu 9 (Pengelolaan Pengguna, Master Unit & Konfigurasi Sistem)
    Route::post('/simkerma/users/store', [SimkermaController::class, 'storeUser'])->name('simkerma.users.store');
    Route::post('/simkerma/users/update', [SimkermaController::class, 'updateUser'])->name('simkerma.users.update');
    Route::post('/simkerma/users/delete', [SimkermaController::class, 'deleteUser'])->name('simkerma.users.delete');
    Route::post('/simkerma/units/store', [SimkermaController::class, 'storeUnit'])->name('simkerma.units.store');
    Route::post('/simkerma/units/toggle', [SimkermaController::class, 'toggleUnit'])->name('simkerma.units.toggle');
    Route::post('/simkerma/units/delete', [SimkermaController::class, 'deleteUnit'])->name('simkerma.units.delete');
    Route::post('/simkerma/settings/save', [SimkermaController::class, 'saveSystemSettings'])->name('simkerma.settings.save');

    // Rute API Helper & Direktori PDDikti / Master Data Mitra
    Route::get('/simkerma/api/universities', [SimkermaController::class, 'searchUniversities'])->name('simkerma.api.universities');
    Route::get('/simkerma/api/partners', [SimkermaController::class, 'searchPartners'])->name('simkerma.api.partners');

    // Rute Verifikasi Internal QR Code (Hanya Dapat Diakses Pihak Internal Terautentikasi)
    Route::get('/verify/{reg_id}/qr.png', [SimkermaController::class, 'downloadQrPng'])->name('simkerma.verify.qr');
    Route::get('/verify/{reg_id?}', [SimkermaController::class, 'verify'])->name('simkerma.verify');
});
