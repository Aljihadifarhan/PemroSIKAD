<?php
// Koneksi database tunggal (singleton via static var) dipakai semua modul
// lewat getDbConnection(). Ubah kredensial di bawah sesuai environment lokal/
// server masing-masing — jangan hardcode kredensial produksi di file ini.

define('DB_HOST', 'localhost');
define('DB_NAME', 'sikad');
define('DB_USER', 'root');
define('DB_PASS', '');

function getDbConnection(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }

    return $pdo;
}
