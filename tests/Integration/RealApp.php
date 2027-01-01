<?php

declare(strict_types=1);

namespace Konanyhin\ModularBoot\Tests\Integration;

use Illuminate\Filesystem\Filesystem;
use Symfony\Component\Process\Process;

/**
 * A new Laravel app with the module of tests/Fixtures/app and this package installed.
 * Installing takes long, so all tests share one app and start without any cache.
 */
final class RealApp
{
    private static ?self $instance = null;

    private function __construct(private readonly string $path) {}

    public static function fresh(): self
    {
        $app = self::$instance ??= self::install();
        $app->usePackage(true);

        return $app;
    }

    /**
     * Turns package discovery of this package on or off.
     */
    public function usePackage(bool $use): void
    {
        $files = new Filesystem;
        $files->delete($files->glob($this->path.'/bootstrap/cache/*.php'));

        $composer = json_decode($files->get($this->path.'/composer.json'), true, flags: JSON_THROW_ON_ERROR);
        $composer['extra']['laravel']['dont-discover'] = $use ? [] : ['konanyhin/modular-boot'];
        $files->put($this->path.'/composer.json', json_encode($composer, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }

    public function artisan(string ...$arguments): string
    {
        return $this->run('artisan', ...$arguments);
    }

    /**
     * @return array{response: string, status: int, console: bool, channels: list<string>}
     */
    public function webRequest(): array
    {
        return json_decode($this->run('state.php'), true, flags: JSON_THROW_ON_ERROR);
    }

    public function read(string $file): string
    {
        return (new Filesystem)->get("{$this->path}/{$file}");
    }

    public function write(string $file, string $contents): void
    {
        (new Filesystem)->put("{$this->path}/{$file}", $contents);
    }

    public function delete(string $file): void
    {
        (new Filesystem)->delete("{$this->path}/{$file}");
    }

    private function run(string ...$command): string
    {
        $process = new Process([PHP_BINARY, ...$command], $this->path, [
            'APP_ENV' => false,
            'CACHE_STORE' => 'array',
            'COLUMNS' => '200',
        ], timeout: 120);
        $process->mustRun();

        return $process->getOutput();
    }

    private static function install(): self
    {
        $files = new Filesystem;
        $path = sys_get_temp_dir().'/modular-boot-app-'.bin2hex(random_bytes(6));
        register_shutdown_function(static fn (): bool => $files->deleteDirectory($path));

        self::composer(['create-project', 'laravel/laravel:'.(getenv('LARAVEL_VERSION') ?: '13.*'), $path, '--no-install', '--no-scripts']);

        $composer = json_decode($files->get($path.'/composer.json'), true, flags: JSON_THROW_ON_ERROR);
        $composer['require']['konanyhin/modular-boot'] = '*';
        $composer['require']['modules/billing'] = '*';
        $composer['repositories'] = [
            ['type' => 'path', 'url' => dirname(__DIR__, 2), 'options' => ['symlink' => false, 'versions' => ['konanyhin/modular-boot' => '1.0.0']]],
            ['type' => 'path', 'url' => 'app-modules/*', 'options' => ['symlink' => true]],
        ];
        $files->put($path.'/composer.json', json_encode($composer, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $files->put($path.'/.env', 'APP_KEY=base64:'.base64_encode(random_bytes(32))."\n");
        $files->copyDirectory(__DIR__.'/../Fixtures/app', $path);

        self::composer(['update', '--no-dev', '--no-progress', '--prefer-dist'], $path);

        return new self($path);
    }

    /**
     * @param  list<string>  $arguments
     */
    private static function composer(array $arguments, ?string $directory = null): void
    {
        (new Process(['composer', ...$arguments, '--no-interaction'], $directory, timeout: 300))->mustRun();
    }
}
