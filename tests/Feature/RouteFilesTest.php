<?php

declare(strict_types=1);

use Illuminate\Broadcasting\BroadcastManager;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Broadcasting\Factory;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Broadcast;

beforeEach(function (): void {
    $this->createModule('billing', [
        'routes/console.php' => <<<'PHP'
            <?php
            Illuminate\Support\Facades\Artisan::command('billing:close', fn () => 0);
            Illuminate\Support\Facades\Schedule::command('billing:close')->daily();
            PHP,
        'routes/channels.php' => "<?php Illuminate\Support\Facades\Broadcast::channel('billing.{id}', fn (): bool => true);",
        'routes/billing-routes.php' => "<?php Illuminate\Support\Facades\Route::get('/bills', fn () => 'ok');",
    ]);

    $this->schedule = fn (): array => array_map(
        static fn (object $event): string => $event->expression.' '.str($event->command)->afterLast(' '),
        $this->app->make(Schedule::class)->events(),
    );
    $this->channels = fn (): array => $this->app->make(Factory::class)->connection()->getChannels()->keys()->all();
});

it('loads each schedule, command and channel once', function (string $boot): void {
    // Act
    $this->{$boot}();

    // Assert
    expect($this->app->make(Kernel::class)->all())->toHaveKey('billing:close')
        ->and(($this->schedule)())->toBe(['0 0 * * * billing:close'])
        ->and(($this->channels)())->toBe(['billing.{id}']);
})->with([
    'routes not cached' => ['bootApp'],
    'routes cached' => ['bootAppWithCachedRoutes'],
]);

it('leaves the route files of a module to the route cache', function (): void {
    // Act
    $this->bootAppWithCachedRoutes();

    // Assert
    $this->get('/bills')->assertNotFound();
});

it('does not load channels.php before broadcasting is used', function (): void {
    // Arrange
    $this->createModule('billing', ['routes/channels.php' => "<?php app()->instance('channels.loaded', true);"]);
    $this->bootAppWithCachedRoutes();
    $before = $this->app->bound('channels.loaded');

    // Act
    $this->app->make(Factory::class);

    // Assert
    expect($before)->toBeFalse()
        ->and($this->app->bound('channels.loaded'))->toBeTrue();
});

it('reads the files of every module', function (): void {
    // Arrange
    $this->createModule('orders', ['routes/channels.php' => "<?php Illuminate\Support\Facades\Broadcast::channel('orders.{id}', fn (): bool => true);"]);

    // Act
    $this->bootAppWithCachedRoutes();

    // Assert
    expect(($this->channels)())->toEqualCanonicalizing(['billing.{id}', 'orders.{id}']);
});

it('adds the channels to a new broadcast manager too', function (): void {
    // Arrange
    $this->bootAppWithCachedRoutes();
    $this->app->make(Factory::class);

    // Act
    $this->app->forgetInstance(BroadcastManager::class);
    Broadcast::clearResolvedInstances();

    // Assert
    expect(($this->channels)())->toBe(['billing.{id}']);
});
