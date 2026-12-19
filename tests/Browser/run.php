<?php

use Illuminate\Contracts\Console\Kernel;
use Laravel\Dusk\Console\ChromeDriverCommand;
use Symfony\Component\Console\Output\ConsoleOutput;
use Symfony\Component\Process\Process;

$root = dirname(__DIR__, 2);
require $root.'/vendor/autoload.php';

if (($argv[1] ?? null) === '--install-driver') {
    try {
        $app = require $root.'/bootstrap/app.php';
        $kernel = $app->make(Kernel::class);
        $kernel->bootstrap();
        $kernel->registerCommand($app->make(ChromeDriverCommand::class));

        $driverOptions = isset($argv[2]) ? ['version' => $argv[2]] : ['--detect' => true];

        exit($kernel->call('dusk:chrome-driver', $driverOptions, new ConsoleOutput()));
    } catch (Throwable $error) {
        fwrite(STDERR, $error->getMessage().PHP_EOL);
        exit(1);
    }
}

if (! is_file($root.'/public/build/manifest.json') || is_file($root.'/public/hot')) {
    fwrite(STDERR, "Stop the Vite dev server and run npm run build before running Dusk.\n");
    exit(1);
}

function availablePort(): int
{
    $socket = stream_socket_server('tcp://127.0.0.1:0');
    if ($socket === false) {
        throw new RuntimeException('Could not allocate a localhost port for Dusk.');
    }

    $address = stream_socket_get_name($socket, false);
    fclose($socket);

    return (int) substr(strrchr($address, ':'), 1);
}

$host = '127.0.0.1:'.availablePort();
$driverPort = availablePort();
$database = tempnam($root.'/storage/framework/testing', 'dusk-');
if ($database === false) {
    throw new RuntimeException('Could not create a temporary SQLite file for Dusk.');
}

$environment = [
    'APP_ENV' => 'testing',
    'APP_KEY' => 'base64:'.base64_encode(random_bytes(32)),
    'APP_URL' => 'http://'.$host,
    'APP_CONFIG_CACHE' => $database.'.config.php',
    'APP_ROUTES_CACHE' => $database.'.routes.php',
    'DB_CONNECTION' => 'sqlite',
    'DB_DATABASE' => $database,
    'DB_URL' => '',
    'ECOFAB_DUSK_DATABASE' => $database,
    'ECOFAB_DUSK_DRIVER_PORT' => (string) $driverPort,
    'SESSION_DRIVER' => 'database',
    'SESSION_DOMAIN' => 'null',
    'SESSION_SECURE_COOKIE' => 'false',
    'SESSION_COOKIE' => 'ecofab_dusk_'.bin2hex(random_bytes(8)),
    'CACHE_STORE' => 'array',
    'QUEUE_CONNECTION' => 'sync',
    'MAIL_MAILER' => 'array',
];

$server = new Process([
    PHP_BINARY, '-S', $host,
    $root.'/vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php',
], $root.'/public', $environment);

$printOutput = static function (string $type, string $buffer): void {
    fwrite($type === Process::ERR ? STDERR : STDOUT, $buffer);
};

try {
    $migration = new Process([
        PHP_BINARY, 'artisan', 'migrate', '--database=sqlite', '--no-interaction',
        '--seed', '--seeder=RolePermissionSeeder',
    ], $root, $environment);
    $migration->mustRun($printOutput);

    $server->setTimeout(10)->start();
    if (! $server->waitUntil(fn ($type, $output) => str_contains($output, 'Development Server (http://'.$host.') started'))) {
        throw new RuntimeException('Dusk server could not start: '.$server->getErrorOutput());
    }

    $tests = new Process([
        PHP_BINARY, 'vendor/bin/phpunit', '--configuration', 'phpunit.dusk.xml',
        ...array_slice($argv, 1),
    ], $root, $environment);
    $exitCode = $tests->setTimeout(null)->run($printOutput);
} finally {
    $server->stop();
    foreach ([$database, $database.'-shm', $database.'-wal'] as $file) {
        if (is_file($file)) {
            unlink($file);
        }
    }
}

exit($exitCode);
