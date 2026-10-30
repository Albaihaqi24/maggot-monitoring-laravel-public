<?php

// Provision only the isolated local instance; credentials never enter source or console output.
declare(strict_types=1);
$project = dirname(__DIR__);
$private = dirname($project).'/.tools/laravel/db-credentials.json';
$credentials = is_file($private) ? json_decode(file_get_contents($private), true, 512, JSON_THROW_ON_ERROR) : [
    'root' => bin2hex(random_bytes(24)),
    'app' => bin2hex(random_bytes(24)),
    'test' => bin2hex(random_bytes(24)),
];
$pdo = new PDO('mysql:host=127.0.0.1;port=33307;charset=utf8mb4', 'root', is_file($private) ? $credentials['root'] : '',
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
if (! is_file($private)) {
    $pdo->exec('ALTER USER \'root\'@\'localhost\' IDENTIFIED BY '.$pdo->quote($credentials['root']));
    file_put_contents($private, json_encode($credentials, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
}
foreach (['app' => 'maggot_monitoring', 'test' => 'maggot_monitoring_test'] as $scope => $database) {
    $username = 'maggot_'.$scope;
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$database` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("CREATE USER IF NOT EXISTS '$username'@'127.0.0.1' IDENTIFIED BY ".$pdo->quote($credentials[$scope]));
    $pdo->exec("ALTER USER '$username'@'127.0.0.1' IDENTIFIED BY ".$pdo->quote($credentials[$scope]));
    $pdo->exec("GRANT ALL PRIVILEGES ON `$database`.* TO '$username'@'127.0.0.1'");
}
$common = "APP_NAME=\"Maggot Monitoring\"\nAPP_ENV=local\nAPP_KEY=\nAPP_DEBUG=true\nAPP_URL=http://127.0.0.1:8000\nAPP_LOCALE=id\nAPP_FALLBACK_LOCALE=id\nAPP_FAKER_LOCALE=id_ID\nMAGGOT_TIMEZONE=Asia/Jakarta\nLOG_CHANNEL=stack\nLOG_LEVEL=debug\nDB_CONNECTION=mysql\nDB_HOST=127.0.0.1\nDB_PORT=33307\nDB_DATABASE=maggot_monitoring\nDB_USERNAME=maggot_app\nDB_PASSWORD=".$credentials['app']."\nSESSION_DRIVER=database\nSESSION_LIFETIME=120\nSESSION_SECURE_COOKIE=false\nCACHE_STORE=file\nQUEUE_CONNECTION=sync\nMAIL_MAILER=log\nMAIL_FROM_ADDRESS=noreply@example.test\nMAIL_FROM_NAME=\"Maggot Monitoring\"\n";
if (! file_exists($project.'/.env')) {
    file_put_contents($project.'/.env', $common);
}
$testing = str_replace(
    ['APP_ENV=local', 'APP_KEY=', 'DB_DATABASE=maggot_monitoring', 'DB_USERNAME=maggot_app', 'DB_PASSWORD='.$credentials['app'], 'SESSION_DRIVER=database'],
    ['APP_ENV=testing', 'APP_KEY=base64:'.base64_encode(random_bytes(32)), 'DB_DATABASE=maggot_monitoring_test', 'DB_USERNAME=maggot_test', 'DB_PASSWORD='.$credentials['test'], 'SESSION_DRIVER=array'],
    $common
)."BCRYPT_ROUNDS=4\n";
if (! file_exists($project.'/.env.testing')) {
    file_put_contents($project.'/.env.testing', $testing);
}
echo "MySQL dev/test siap; akun database dipisah dan kredensial lokal disimpan tanpa dicetak.\n";
