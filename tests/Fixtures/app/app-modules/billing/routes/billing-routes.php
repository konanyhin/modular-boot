<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

Route::get(config('billing.path', 'config-not-loaded'), fn (): string => 'bills in '.config('billing.currency'));
