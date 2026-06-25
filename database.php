<?php
// ============================================================
//  config/database.php
//  Konfigurasi koneksi MySQL 8 untuk Sistem HR
//  Simpan file ini di folder: config/
// ============================================================

define('DB_HOST',     'localhost');
define('DB_PORT',     '3306');
define('DB_NAME',     'db_hr');
define('DB_USER',     'root');          // ganti dengan user MySQL Anda
define('DB_PASS',     '');              // ganti dengan password MySQL Anda
define('DB_CHARSET',  'utf8mb4');

/**
 * Membuat koneksi PDO ke MySQL 8
 * PDO lebih aman dari mysqli karena mendukung Prepared Statement penuh
 */
function koneksi(): PDO {
    static $pdo = null;

    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST
             . ";port=" . DB_PORT
             . ";dbname=" . DB_NAME
             . ";charset=" . DB_CHARSET;

        $opsi = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,  // pakai prepared statement asli
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $opsi);
        } catch (PDOException $e) {
            http_response_code(500);
            die('Koneksi database gagal. Periksa MySQL, nama database, dan kredensial pada database.php.');
        }
    }

    return $pdo;
}
