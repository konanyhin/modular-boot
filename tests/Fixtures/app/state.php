<?php

declare(strict_types=1);

/*
 * Handles one web request and prints what it saw.
 */

use Illuminate\Contracts\Broadcasting\Factory;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;

require __DIR__.'/vendor/autoload.php';

$app = require __DIR__.'/bootstrap/app.php';
$response = $app->make(Kernel::class)->handle(Request::create('/bills'));
$consoleFile = realpath(__DIR__.'/app-modules/billing/routes/console.php');
$loadedConsole = in_array($consoleFile, get_included_files(), true);

echo json_encode([
    'response' => $response->getContent(),
    'status' => $response->getStatusCode(),
    'console' => $loadedConsole,
    'channels' => $app->make(Factory::class)->connection()->getChannels()->keys()->all(),
]);
