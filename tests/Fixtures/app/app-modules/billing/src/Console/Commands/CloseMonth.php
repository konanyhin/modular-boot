<?php

declare(strict_types=1);

namespace Modules\Billing\Console\Commands;

use Illuminate\Console\Command;

final class CloseMonth extends Command
{
    protected $signature = 'billing:close';

    public function handle(): int
    {
        return self::SUCCESS;
    }
}
