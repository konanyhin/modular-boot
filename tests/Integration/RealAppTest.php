<?php

declare(strict_types=1);

use Konanyhin\ModularBoot\Tests\Integration\RealApp;

beforeEach(function (): void {
    $this->app = RealApp::fresh();
});

dataset('caches', [
    'nothing cached' => [[]],
    'routes cached' => [['route:cache']],
    'config cached' => [['config:cache']],
    'modules cached' => [['modules:cache']],
    'everything cached' => [['optimize']],
    'optimized twice' => [['optimize', 'optimize']],
]);

it('keeps the schedule, commands and channels of a module', function (array $commands): void {
    // Arrange
    foreach ($commands as $command) {
        $this->app->artisan($command);
    }

    // Act
    $schedule = $this->app->artisan('schedule:list');
    $reminded = $this->app->artisan('billing:remind');
    $channels = $this->app->artisan('channel:list');

    // Assert
    expect(substr_count($schedule, 'billing:close'))->toBe(1)
        ->and($reminded)->toContain('reminded')
        ->and(substr_count($channels, 'billing.{id}'))->toBe(1);
})->with('caches');

it('serves a web request with the config and channels of a module', function (array $commands): void {
    // Arrange
    foreach ($commands as $command) {
        $this->app->artisan($command);
    }

    // Act
    $state = $this->app->webRequest();

    // Assert
    expect($state['status'])->toBe(200)
        ->and($state['response'])->toBe('bills in EUR')
        ->and($state['channels'])->toBe(['billing.{id}']);
})->with('caches');

it('does not load console.php in a web request when routes are cached', function (): void {
    // Arrange
    $this->app->artisan('optimize');

    // Act
    $state = $this->app->webRequest();

    // Assert
    expect($state['console'])->toBeFalse();
});

it('lets the config file of the app win', function (string ...$commands): void {
    // Arrange
    $this->app->write('config/billing.php', "<?php return ['currency' => 'USD'];");

    foreach ($commands as $command) {
        $this->app->artisan($command);
    }

    // Act
    $state = $this->app->webRequest();
    $this->app->delete('config/billing.php');

    // Assert
    expect($state['response'])->toBe('bills in USD');
})->with([
    'nothing cached' => [],
    'everything cached' => ['optimize'],
]);

it('can clear the caches after files of a module are deleted', function (string $cache, string $clear, array $files): void {
    // Arrange
    $this->app->artisan($cache);
    $contents = array_map(fn (string $file): string => $this->app->read('app-modules/billing/'.$file), $files);

    foreach ($files as $file) {
        $this->app->delete('app-modules/billing/'.$file);
    }

    // Act
    try {
        $this->app->artisan('channel:list');
        $cleared = $this->app->artisan($clear);
    } finally {
        foreach ($files as $index => $file) {
            $this->app->write('app-modules/billing/'.$file, $contents[$index]);
        }
    }

    // Assert
    expect($cleared)->not->toBeEmpty();
})->with([
    'everything cached' => ['optimize', 'optimize:clear', ['config/billing.php', 'routes/console.php', 'routes/channels.php']],
    // Without cached routes, internachi/modular loads the route files itself, and fails when they are deleted.
    'modules cached' => ['modules:cache', 'modules:clear', ['config/billing.php']],
]);

/*
 * When this fails, internachi/modular has fixed the gap. Stop loading the files here then, or schedules run twice.
 */
it('is still needed: internachi/modular alone loses these files', function (): void {
    // Arrange
    $this->app->usePackage(false);
    $before = $this->app->artisan('schedule:list');
    $this->app->artisan('route:cache');

    // Act
    $after = $this->app->artisan('schedule:list');
    $state = $this->app->webRequest();

    // Assert
    expect($before)->toContain('billing:close')
        ->and($after)->not->toContain('billing:close')
        ->and($state['channels'])->toBe([])
        ->and($state['status'])->toBe(404);
});
