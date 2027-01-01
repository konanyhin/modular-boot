<?php

declare(strict_types=1);

namespace Konanyhin\ModularBoot\Plugins;

use Closure;
use Illuminate\Foundation\Application;
use Illuminate\Support\Collection;
use InterNACHI\Modular\Plugins\Plugin;
use InterNACHI\Modular\Support\FinderFactory;
use SplFileInfo;

/**
 * Loads a file of routes/ that holds no routes. internachi/modular loads every file of
 * that folder, but none when the routes are cached, and the route cache holds only routes.
 */
abstract class RouteFilePlugin extends Plugin
{
    /**
     * The file name in the routes folder of a module.
     */
    abstract protected static function file(): string;

    /**
     * The service that the file adds to. The file is loaded when something uses that service.
     *
     * @return class-string
     */
    abstract protected static function service(): string;

    final public static function boot(Closure $handler, Application $app): void
    {
        if (! $app->routesAreCached()) {
            return;
        }

        $app->afterResolving(static::service(), static function () use ($handler): void {
            $handler(static::class);
        });

        if ($app->resolved(static::service())) {
            $handler(static::class);
        }
    }

    /**
     * @return list<string>
     */
    final public function discover(FinderFactory $finders): array
    {
        /** @var list<SplFileInfo> $routeFiles */
        $routeFiles = $finders->routeFileFinder()->values()->all();

        return array_values((new Collection($routeFiles))
            ->filter(static fn (SplFileInfo $file): bool => $file->getFilename() === static::file())
            ->map(static fn (SplFileInfo $file): string => (string) $file->getRealPath())
            ->sort()
            ->all());
    }

    /**
     * @param  Collection<int, string>  $data
     */
    final public function handle(Collection $data): void
    {
        // A file from the cached list may be deleted since. Artisan must still start, or no command can clear the cache.
        foreach ($data->filter(static fn (string $file): bool => is_file($file)) as $file) {
            require $file;
        }
    }
}
