<?php

use Illuminate\Database\Capsule\Manager as Capsule;

$envFile = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . '.env';

if (is_file($envFile)) {
    foreach (parse_ini_file($envFile, false, INI_SCANNER_RAW) ?: [] as $key => $value) {
        if (getenv($key) === false) {
            putenv($key . '=' . $value);
        }
    }
}

$capsule = new Capsule();

$capsule->addConnection([
    'driver'    => 'mysql',
    'host'      => getenv('DB_HOST') ?: '127.0.0.1',
    'port'      => (int) (getenv('DB_PORT') ?: 3306),
    'database'  => getenv('DB_DATABASE') ?: 'sistema web de gestión de incapacidades médicas',
    'username'  => getenv('DB_USERNAME') ?: 'root',
    'password'  => getenv('DB_PASSWORD') ?: '',
    'charset'   => 'utf8mb4',
    'collation' => 'utf8mb4_unicode_ci',
    'prefix'    => '',
]);

$capsule->setAsGlobal();
$capsule->bootEloquent();
