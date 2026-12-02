<?php
declare(strict_types=1);

$dbHost = 'localhost';
$dbName = 'bcms';
$dbUser = 'bcms_user';
$dbPass = 'Bcms@2026!StrongPass';
$dbCharset = 'utf8mb4';

$dsn = "mysql:host={$dbHost};dbname={$dbName};charset={$dbCharset}";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
    PDO::ATTR_PERSISTENT         => false,
];

try {
    $pdo = new PDO($dsn, $dbUser, $dbPass, $options);
} catch (PDOException $e) {
    error_log('BCMS Database Error: ' . $e->getMessage());

    throw new RuntimeException(
        'Database Connection Error: Unable to connect to the database. Please check your configuration and try again.'
    );
}
