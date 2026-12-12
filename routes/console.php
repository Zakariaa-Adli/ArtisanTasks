<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Batch 9: prune expired/revoked Sanctum tokens daily so the
// personal_access_tokens table does not grow without bound.
Schedule::command('sanctum:prune-expired')->daily();
