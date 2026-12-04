<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use App\Services\FSMWorkflowEngineService;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

Artisan::command('simkerma:check-expiry', function (FSMWorkflowEngineService $fsmService) {
    $result = $fsmService->syncExpirationStatuses();
    $this->info("Diperiksa: {$result['checked']} dokumen | Akan Berakhir (WARNING): {$result['to_warning']} | Kedaluwarsa (EXPIRED): {$result['to_expired']}");
})->purpose('Periksa otomatis dokumen kerja sama yang menyentuh ambang H-N atau melewati masa berlaku');

Schedule::command('simkerma:check-expiry')->daily();
