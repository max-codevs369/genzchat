<?php

use Illuminate\Foundation\Inspiring;
use App\Models\Status;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('statuses:prune', function () {
    $count = 0;
    Status::where('expires_at', '<=', now())->each(function (Status $status) use (&$count) {
        $status->delete();
        $count++;
    });
    $this->info("{$count} status kedaluwarsa dihapus.");
})->purpose('Hapus status yang sudah lewat 24 jam');

Schedule::command('statuses:prune')->hourly();
