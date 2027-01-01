<?php

declare(strict_types=1);

namespace Konanyhin\ModularBoot\Plugins;

use Closure;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Foundation\Application;
use Illuminate\Support\Collection;
use InterNACHI\Modular\Plugins\Plugin;
use InterNACHI\Modular\Support\FinderFactory;
use SplFileInfo;
use UnexpectedValueException;

/**
 * Merges config/billing.php of a module into the "billing" config. The values of the app win.
 */
final class ConfigPlugin extends Plugin
{
    public function __construct(private readonly Repository $config) {}

    /**
     * The service provider handles this plugin while it registers: the other plugins load
     * route files when the app boots, and those may read the config.
     */
    public static function boot(Closure $handler, Application $app): void {}

    /**
     * @return list<string>
     */
    public function discover(FinderFactory $finders): array
    {
        /** @var list<SplFileInfo> $composerFiles */
        $composerFiles = $finders->moduleComposerFileFinder()->values()->all();

        return array_values((new Collection($composerFiles))
            ->map(static fn (SplFileInfo $file): string => $file->getPath())
            ->sort()
            ->flatMap(static fn (string $module): array => glob($module.'/config/*.php') ?: [])
            ->all());
    }

    /**
     * @param  Collection<int, string>  $data
     */
    public function handle(Collection $data): void
    {
        // A file from the cached list may be deleted since. Artisan must still start, or no command can clear the cache.
        foreach ($data->filter(static fn (string $file): bool => is_file($file)) as $file) {
            // The closure keeps the variables of the config file away from the ones used here.
            $values = (static fn (): mixed => require $file)();

            if (! is_array($values)) {
                throw new UnexpectedValueException("The config file [{$file}] must return an array.");
            }

            $key = basename($file, '.php');
            $existing = $this->config->get($key, []);

            $this->config->set($key, array_merge($values, is_array($existing) ? $existing : []));
        }
    }
}
