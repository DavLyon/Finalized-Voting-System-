<?php
require_once __DIR__ . '/config.php';

function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $host = DB_HOST;
        $port = DB_PORT;
        $dsn  = "mysql:host={$host};port={$port};dbname=" . DB_NAME . ";charset=utf8mb4";
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                // Required for some cloud MySQL providers (Railway, PlanetScale)
                PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT => false,
            ]);
        } catch (PDOException $e) {
            // In production, don't expose DB errors
            if (IS_PROD) {
                error_log('DB Connection Error: ' . $e->getMessage());
                die(json_encode(['error' => 'Database connection failed. Check environment variables.']));
            }
            throw $e;
        }
    }
    return $pdo;
}
