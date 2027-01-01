<?php

declare(strict_types=1);

namespace Konanyhin\ModularBoot\Plugins;

use Illuminate\Contracts\Broadcasting\Factory;

/**
 * Keeps the broadcast channels of modules when the routes are cached. Channel authorization uses the factory and never resolves the Broadcaster contract.
 */
final class ChannelRoutesPlugin extends RouteFilePlugin
{
    protected static function file(): string
    {
        return 'channels.php';
    }

    protected static function service(): string
    {
        return Factory::class;
    }
}
