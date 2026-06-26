<?php
/**
 * Conexión a la base de datos (PDO).
 * Detecta automáticamente si corre en local (XAMPP) o en producción
 * (hosting tipo InfinityFree). Solo edita el bloque de PRODUCCIÓN.
 */
declare(strict_types=1);

/* ¿Estamos en local? (XAMPP o consola) */
$__host = $_SERVER['SERVER_NAME'] ?? ($_SERVER['HTTP_HOST'] ?? '');
$__esLocal = (PHP_SAPI === 'cli')
    || str_contains($__host, 'localhost')
    || str_contains($__host, '127.0.0.1');

if ($__esLocal) {
    /* ===== LOCAL (XAMPP) — no tocar ===== */
    define('DB_HOST', '127.0.0.1');
    define('DB_NAME', 'tours_db');
    define('DB_USER', 'root');
    define('DB_PASS', '');
} else {
    /* ===== PRODUCCIÓN (InfinityFree) — EDITA ESTOS 4 DATOS =====
       Los obtienes en el panel de InfinityFree → MySQL Databases.
       Ejemplo:
         Host:     sql123.infinityfree.com
         Database: epiz_12345678_tours_db
         Username: epiz_12345678
         Password: (la que definiste)                                  */
    define('DB_HOST', 'sql103.infinityfree.com');
    define('DB_NAME', 'if0_42225023_tours_db');
    define('DB_USER', 'if0_42225023');
    define('DB_PASS', 'haCGeSvSAXj');
}

const DB_CHARSET = 'utf8mb4';

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
        $opciones = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $opciones);
        } catch (PDOException $e) {
            http_response_code(500);
            die('Error de conexión a la base de datos: ' . htmlspecialchars($e->getMessage()));
        }
    }
    return $pdo;
}
