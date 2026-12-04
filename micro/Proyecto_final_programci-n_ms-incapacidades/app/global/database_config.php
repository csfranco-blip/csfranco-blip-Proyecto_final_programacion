<?php

use Illuminate\Database\Capsule\Manager as Capsule;

$envFile = $envFile ?? __DIR__ . '/../../.env';

if (is_file($envFile)) {
    foreach (parse_ini_file($envFile, false, INI_SCANNER_RAW) ?: [] as $key => $value) {
        if (getenv($key) === false) {
            putenv($key . '=' . $value);
        }
    }
}

$capsule = new Capsule();
$databaseHost = getenv('DB_HOST') ?: '127.0.0.1';
$databasePort = getenv('DB_PORT');

if ($databasePort === false || $databasePort === '') {
    $databasePort = 3306;

    foreach ([3306, 3307] as $candidatePort) {
        $socket = @fsockopen($databaseHost, $candidatePort, $errorCode, $errorMessage, 0.25);

        if ($socket !== false) {
            fclose($socket);
            $databasePort = $candidatePort;
            break;
        }
    }
}

$capsule->addConnection([
    'driver'    => 'mysql',
    'host'      => $databaseHost,
    'port'      => (int) $databasePort,
    'database'  => getenv('DB_DATABASE') ?: 'ms_incapacidades',
    'username'  => getenv('DB_USERNAME') ?: 'root',
    'password'  => getenv('DB_PASSWORD') ?: '',
    'charset'   => 'utf8mb4',
    'collation' => 'utf8mb4_unicode_ci',
    'prefix'    => '',
]);

$capsule->setAsGlobal();
$capsule->bootEloquent();
