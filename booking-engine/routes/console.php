<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment('Studio Nexa Booking Engine');
});

Schedule::command('ical:sync')->everyFifteenMinutes();
