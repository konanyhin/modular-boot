<?php

declare(strict_types=1);

namespace Konanyhin\ModularBoot;

use Illuminate\Contracts\Foundation\CachesConfiguration;
use Illuminate\Support\ServiceProvider;
use InterNACHI\Modular\PluginRegistry;
use InterNACHI\Modular\Support\ModularServiceProvider;
use InterNACHI\Modular\Support\PluginHandler;
use Konanyhin\ModularBoot\Plugins\ChannelRoutesPlugin;
use Konanyhin\ModularBoot\Plugins\ConfigPlugin;
use Konanyhin\ModularBoot\Plugins\ConsoleRoutesPlugin;

final class ModularBootServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Laravel registers a provider once, so this only matters when it comes after this one.
        $this->app->register(ModularServiceProvider::class);

        $this->app->make(PluginRegistry::class)->add(
            ConfigPlugin::class,
            ConsoleRoutesPlugin::class,
            ChannelRoutesPlugin::class,
        );

        if (! $this->app instanceof CachesConfiguration || ! $this->app->configurationIsCached()) {
            $this->app->make(PluginHandler::class)->handle(ConfigPlugin::class);
        }
    }
}
