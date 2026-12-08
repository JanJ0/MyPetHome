<?php
declare(strict_types=1);

require_once __DIR__ . '/environment.php';

$host = appEnv('DB_HOST') ?: 'localhost';
$port = appEnv('DB_PORT') ?: '3306';
$dbname = appEnv('DB_NAME') ?: 'mypethome';
$username = appEnv('DB_USER') ?: 'root';
$password = appEnv('DB_PASS', '');
if ($password === null) {
    $password = '';
}

try {
    $pdo = new PDO(
        "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $exception) {
    error_log('Error de conexión MySQL: ' . $exception->getMessage());
    http_response_code(500);
    exit('No se pudo conectar con la base de datos. Inténtalo más tarde.');
}