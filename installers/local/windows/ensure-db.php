<?php

// Dipanggil installer Windows: php ensure-db.php host port nama user password
[$host, $port, $name, $user, $pass] = array_slice($argv, 1);
$name = preg_replace('/[^A-Za-z0-9_]/', '', (string) $name);
if ($name === '') {
    fwrite(STDERR, "Nama database tidak valid.\n");
    exit(1);
}

$dsn = 'mysql:host='.$host.';port='.$port;
try {
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_TIMEOUT => 5,
    ]);
    $pdo->exec('CREATE DATABASE IF NOT EXISTS `'.$name.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    echo "OK\n";
    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage()."\n");
    exit(1);
}
