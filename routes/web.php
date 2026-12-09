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

// Rute Utama Aplikasi Internal SIMKERMA (Mendukung Menu 1 s.d. 7)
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

// Rute API Helper & Direktori PDDikti / Master Data Mitra
Route::get('/simkerma/api/universities', [SimkermaController::class, 'searchUniversities'])->name('simkerma.api.universities');
Route::get('/simkerma/api/partners', [SimkermaController::class, 'searchPartners'])->name('simkerma.api.partners');

// Rute Verifikasi Publik QR Code (Bisa diakses via /verify/{reg_id} atau ?action=verify&reg=...)
Route::get('/verify/{reg_id}/qr.png', [SimkermaController::class, 'downloadQrPng'])->name('simkerma.verify.qr');
Route::get('/verify/{reg_id?}', [SimkermaController::class, 'verify'])->name('simkerma.verify');
