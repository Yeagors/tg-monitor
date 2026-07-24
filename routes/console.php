<?php

declare(strict_types=1);

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Матчинг через Batch API: собираем отложенные оценки и опрашиваем батчи.
Schedule::command('matching:submit-batch')
    ->everyFiveMinutes()
    ->withoutOverlapping();

Schedule::command('matching:poll-batches')
    ->everyFiveMinutes()
    ->withoutOverlapping();
