# modular-boot

Loads the parts of a module that [`internachi/modular`](https://github.com/InterNACHI/modular) leaves out when Laravel boots:

| In a module | `internachi/modular` alone | With `modular-boot` |
| --- | --- | --- |
| `config/*.php` | never loaded | loaded |
| `routes/console.php`: schedules and closure commands | lost when routes are cached | always loaded |
| `routes/channels.php`: broadcast channels | lost when routes are cached | always loaded |

`php artisan optimize` caches the routes, so a usual deploy loses the schedules of your modules without an error.

## Requirements

- PHP 8.3+
- Laravel 12 or 13
- `internachi/modular` 3.x

## Installation

```bash
composer require konanyhin/modular-boot
```

There is nothing to configure. It works with `optimize`, `config:cache`, `route:cache` and `modules:cache`.

## Config

The file name is the config key, as in the app:

```php
// app-modules/billing/config/billing.php
return ['currency' => 'EUR'];

config('billing.currency'); // EUR
```

- To change a value in the app, create `config/billing.php` there. Its values win. As with Laravel's `mergeConfigFrom()`, only the first level is merged.
- When two modules have a file with the same name, the first module in alphabetical order wins. Name the file after the module to avoid that.
- The config is available in the route files of modules and in the `boot()` method of every service provider. A provider that registers before this package cannot read it in `register()`.

## Schedules, commands and channels

Use the same file names as in the app. Files with other names, such as `billing-console.php`, are lost when routes are cached.

- `routes/console.php` for `Schedule::...` and `Artisan::command(...)`
- `routes/channels.php` for `Broadcast::channel(...)`

With cached routes, `console.php` is loaded when Artisan is used and `channels.php` when broadcasting is used, so other web requests do not pay for them.

## Testing

```bash
composer test              # unit and feature tests
composer test:coverage     # with a 90% minimum
composer test:integration  # in a new Laravel app; needs network access
composer lint              # Pint, Rector, Larastan (max)
```

One integration test checks that `internachi/modular` still has this gap. When it fails, the gap is fixed there, and this package must stop loading those files.

## Contributing

All changes go through pull requests that use scoped [conventional commits](https://www.conventionalcommits.org/). Tests are written first. See [AGENTS.md](AGENTS.md).

## License

MIT. See [LICENSE.md](LICENSE.md).
