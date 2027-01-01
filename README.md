# Modular Boot

Load config files, schedules, closure commands and broadcast channels from the modules of [`internachi/modular`](https://github.com/InterNACHI/modular), also when your routes are cached.

## Why you need it

`php artisan optimize` caches your routes, and most apps run it on every deploy. From then on, `internachi/modular` no longer loads the route files of your modules. Routes still work, because they are in the cache. But **schedules stop running and broadcast channels disappear, without an error**.

Config files of modules are never loaded at all. This package fixes both:

| In a module | `internachi/modular` alone | With Modular Boot |
| --- | --- | --- |
| `config/*.php` | Never loaded | Loaded |
| Schedules and closure commands in `routes/console.php` | Lost when routes are cached | Always loaded |
| Broadcast channels in `routes/channels.php` | Lost when routes are cached | Always loaded |

## Requirements

- PHP 8.3+
- Laravel 12 or 13
- `internachi/modular` 3.x

## Installation

```bash
composer require konanyhin/modular-boot
```

That's all. There is nothing to configure, and it works with `optimize`, `config:cache`, `route:cache` and `modules:cache`.

## Config files

Put config files in the `config` folder of a module. The file name is the config key, as in the app:

```php
// app-modules/billing/config/billing.php

return [
    'currency' => 'EUR',
    'vat' => 19,
];
```

```php
config('billing.currency'); // EUR
```

### Overriding values in the app

Create a file with the same name in the `config` folder of the app. Its values win, and the others still come from the module:

```php
// config/billing.php

return [
    'currency' => 'USD',
];
```

```php
config('billing.currency'); // USD
config('billing.vat');      // 19
```

Only the first level is merged. To change one value of a nested array, repeat the whole array. Laravel's `mergeConfigFrom()` works the same way.

### Good to know

- **Name the file after the module.** If two modules have a config file with the same name, the values of the first module in alphabetical order win.
- **Read module config in `boot()`, not in `register()`.** A service provider that is registered before this package can't see the values in its `register()` method yet.

## Schedules, commands and channels

Use the same file names as in the app:

```php
// app-modules/billing/routes/console.php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('billing:remind', function (): void {
    $this->info('Reminders sent.');
});

Schedule::command('billing:remind')->daily();
```

```php
// app-modules/billing/routes/channels.php

use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('billing.{id}', fn ($user, int $id): bool => $user->id === $id);
```

To check your modules, cache the routes and list what is left:

```bash
php artisan route:cache
php artisan schedule:list
php artisan channel:list
```

> [!WARNING]
> Only files with exactly these names are loaded when routes are cached. Schedules in a file such as `routes/billing-console.php` are still lost.

With cached routes, `console.php` is loaded only when Artisan is used, and `channels.php` only when broadcasting is used. Other web requests are not slowed down.

## Related packages

- [Modular Commands](https://github.com/konanyhin/modular-commands): add a `--module` option to third-party Artisan commands
- [Modular Pest](https://github.com/konanyhin/modular-pest): run the tests of one module, and enforce module boundaries

## Testing

```bash
composer test
composer test:integration
```

The integration tests install a new Laravel app, so they need network access. One of them checks that `internachi/modular` still loses these files when routes are cached. When it fails, that is fixed there, and this package must stop loading them.

## Contributing

Thank you for considering contributing to Modular Boot! Please see [CONTRIBUTING](.github/CONTRIBUTING.md) for details.

## License

Modular Boot is open-sourced software licensed under the [MIT license](LICENSE.md).
