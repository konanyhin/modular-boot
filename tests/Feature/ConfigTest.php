<?php

declare(strict_types=1);

it('loads the config files of a module under their file names', function (): void {
    // Arrange
    $this->createModule('billing', [
        'config/billing.php' => "<?php return ['currency' => 'EUR'];",
        'config/invoices.php' => "<?php return ['prefix' => 'INV'];",
    ]);

    // Act
    $this->bootApp();

    // Assert
    expect(config('billing.currency'))->toBe('EUR')
        ->and(config('invoices.prefix'))->toBe('INV');
});

it('ignores the variables of a config file', function (): void {
    // Arrange
    $this->createModule('billing', [
        'config/billing.php' => "<?php \$file = 'export.csv'; \$key = 'export'; return ['export' => \$file];",
    ]);

    // Act
    $this->bootApp();

    // Assert
    expect(config('billing'))->toBe(['export' => 'export.csv'])
        ->and(config('export'))->toBeNull();
});

it('keeps the values of the app', function (): void {
    // Arrange
    $this->createModule('billing', ['config/billing.php' => "<?php return ['currency' => 'EUR', 'vat' => 19];"]);
    $this->appConfig = ['billing' => ['currency' => 'USD']];

    // Act
    $this->bootApp();

    // Assert
    expect(config('billing'))->toBe(['currency' => 'USD', 'vat' => 19]);
});

it('gives the first module in alphabetical order precedence', function (): void {
    // Arrange
    $this->createModule('orders', ['config/shop.php' => "<?php return ['name' => 'orders', 'orders' => true];"]);
    $this->createModule('billing', ['config/shop.php' => "<?php return ['name' => 'billing'];"]);

    // Act
    $this->bootApp();

    // Assert
    expect(config('shop'))->toMatchArray(['name' => 'billing', 'orders' => true]);
});

it('makes the config available in the route files of a module', function (): void {
    // Arrange
    $this->createModule('billing', [
        'config/billing.php' => "<?php return ['path' => 'bills'];",
        'routes/billing-routes.php' => "<?php Illuminate\Support\Facades\Route::get(config('billing.path', 'missing'), fn () => 'ok');",
    ]);

    // Act
    $this->bootApp();

    // Assert
    $this->get('/bills')->assertOk();
});

it('reads a custom modules directory', function (): void {
    // Arrange
    $this->appConfig = ['app-modules' => ['modules_directory' => 'modules']];
    $this->createModule('billing', ['config/billing.php' => "<?php return ['currency' => 'EUR'];"], directory: 'modules');

    // Act
    $this->bootApp();

    // Assert
    expect(config('billing.currency'))->toBe('EUR');
});

it('does not read module config files when the config is cached', function (): void {
    // Arrange
    $this->createModule('billing', ['config/billing.php' => "<?php throw new Exception('must not be read');"]);
    $this->appConfig = ['billing' => ['currency' => 'cached']];
    $this->configIsCached = true;

    // Act
    $this->bootApp();

    // Assert
    expect(config('billing.currency'))->toBe('cached');
});

it('explains which config file does not return an array', function (): void {
    // Arrange
    $this->createModule('billing', ['config/billing.php' => '<?php // empty']);

    // Act & Assert
    expect(fn () => $this->bootApp())
        ->toThrow(UnexpectedValueException::class, 'app-modules/billing/config/billing.php] must return an array');
});

it('boots without modules', function (): void {
    // Arrange
    rmdir($this->root.'/app-modules');

    // Act
    $this->bootApp();

    // Assert
    expect($this->app->isBooted())->toBeTrue();
});
