
<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use App\Services\QueueAutomationService;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');


// OTOMATISASI ANTREAN DAN MESIN
Schedule::call(function () {

    $automation = app(QueueAutomationService::class);

    // 1. Selesaikan penggunaan mesin yang timer 30 menitnya habis.
    $automation->completeExpiredUsages();

    // 2. Lewati antrean yang tidak dikonfirmasi dalam 5 menit.
    $automation->expireUnconfirmedQueues();

    // 3. Cari mesin kosong dan panggil antrean berikutnya.
    $automation->dispatchAvailableMachines();
})
    ->everyMinute()
    ->name('queue-automation')
    ->withoutOverlapping();
