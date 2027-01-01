<?php

declare(strict_types=1);

namespace Konanyhin\ModularBoot\Tests;

use Illuminate\Filesystem\Filesystem;
use InterNACHI\Modular\Support\ModularServiceProvider;
use Konanyhin\ModularBoot\ModularBootServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

/**
 * Each test has its own app folder. Write the modules first, then boot the app.
 */
abstract class TestCase extends Orchestra
{
    protected string $root;

    /** @var array<string, mixed> the config of the app, which Testbench does not read from files */
    protected array $appConfig = [];

    protected bool $configIsCached = false;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir().'/modular-boot-'.bin2hex(random_bytes(6));
        $files = new Filesystem;
        $files->ensureDirectoryExists($this->root.'/bootstrap/cache');
        $files->ensureDirectoryExists($this->root.'/app-modules');

        $this->root = (string) realpath($this->root);

        parent::setUp();
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        (new Filesystem)->deleteDirectory($this->root);
    }

    protected function getApplicationBasePath(): string
    {
        return $this->root;
    }

    /**
     * @return list<class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [ModularServiceProvider::class, ModularBootServiceProvider::class];
    }

    /**
     * Laravel loads the config before it registers providers, and defineEnvironment() runs after that.
     */
    protected function resolveApplicationConfiguration($app): void
    {
        parent::resolveApplicationConfiguration($app);

        $app->make('config')->set($this->appConfig);

        if ($this->configIsCached) {
            $app->instance('config_loaded_from_cache', true);
        }
    }

    /**
     * @param  array<string, string>  $files  path in the module => contents
     */
    protected function createModule(string $name, array $files, string $directory = 'app-modules'): void
    {
        $this->write("{$directory}/{$name}/composer.json", json_encode([
            'name' => 'modules/'.$name,
            'autoload' => ['psr-4' => ['Modules\\'.ucfirst($name).'\\' => 'src/']],
        ], JSON_THROW_ON_ERROR));

        foreach ($files as $path => $contents) {
            $this->write("{$directory}/{$name}/{$path}", $contents);
        }
    }

    protected function write(string $path, string $contents): void
    {
        $files = new Filesystem;
        $files->ensureDirectoryExists(dirname("{$this->root}/{$path}"));
        $files->put("{$this->root}/{$path}", $contents);
    }

    protected function bootApp(): void
    {
        $this->refreshApplication();
    }

    protected function bootAppWithCachedRoutes(): void
    {
        $this->write('bootstrap/cache/routes-v7.php', "<?php app('router')->setCompiledRoutes(['compiled' => [false, [], [], [], null], 'attributes' => []]);");

        $this->bootApp();
    }
}
