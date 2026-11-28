<?php
/*
 * Koneksi ke database MySQL (phpMyAdmin) lewat PDO.
 * Sesuaikan 4 nilai di bawah jika pengaturan MySQL Anda berbeda.
 * Bawaan XAMPP/Laragon: host localhost, user root, kata sandi kosong.
 */
define("DB_HOST", "localhost");
define("DB_NAME", "museum_penataran");
define("DB_USER", "root");
define("DB_PASS", "");

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
        } catch (PDOException $ex) {
            http_response_code(500);
            exit("Koneksi database gagal. Pastikan MySQL menyala, database "
                . htmlspecialchars(DB_NAME) . " sudah diimpor (database.sql), "
                . "dan pengaturan di koneksi.php sudah benar.");
        }
    }
    return $pdo;
}
