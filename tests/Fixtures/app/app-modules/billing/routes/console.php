<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('billing:remind', function (): void {
    $this->info('reminded');
});

Schedule::command('billing:close')->daily();
