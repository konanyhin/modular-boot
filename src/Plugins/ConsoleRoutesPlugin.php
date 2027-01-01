<?php

declare(strict_types=1);

namespace Konanyhin\ModularBoot\Plugins;

use Illuminate\Contracts\Console\Kernel;

/**
 * Keeps the schedules and closure commands of modules when the routes are cached.
 */
final class ConsoleRoutesPlugin extends RouteFilePlugin
{
    protected static function file(): string
    {
        return 'console.php';
    }

    protected static function service(): string
    {
        return Kernel::class;
    }
}
