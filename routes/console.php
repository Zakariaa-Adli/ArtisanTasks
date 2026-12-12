<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Batch 9: prune expired Sanctum tokens daily (the command keeps
// tokens that expired within the last 24h by default) so the
// personal_access_tokens table does not grow without bound.
Schedule::command('sanctum:prune-expired')->daily();
