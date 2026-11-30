<?php
// Sesuaikan dengan database di cPanel (MySQL Databases)
const DB_HOST = 'sql102.infinityfree.com';
const DB_NAME = 'if0_43337813_db_dailyincome';
const DB_USER = 'if0_43337813';
const DB_PASS = 'dailyincome2026';

// ===== LOGIN =====
// WAJIB diganti sebelum upload! Gunakan password panjang & unik.
const ADMIN_USER = 'kiki';
const ADMIN_PASS = 'pandeglang18';   // boleh juga berisi hash bcrypt ($2y$...)

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }
    return $pdo;
}

/**
 * Membuat / memperbarui tabel secara otomatis (aman dijalankan berulang).
 * Tidak perlu lagi import database.sql secara manual saat ada pembaruan.
 */
function ensure_schema(): void {
    $pdo = db();
    $pdo->exec("CREATE TABLE IF NOT EXISTS transactions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        tanggal DATE NOT NULL,
        tindakan VARCHAR(255) NOT NULL,
        kategori ENUM('Service','Sparepart','Jual HP') DEFAULT 'Service',
        pemasukan INT NOT NULL,
        modal INT NOT NULL DEFAULT 0,
        catatan VARCHAR(255) NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_tanggal (tanggal)
    ) ENGINE=InnoDB");
    if (!$pdo->query("SHOW COLUMNS FROM transactions LIKE 'modal'")->fetch()) {
        $pdo->exec("ALTER TABLE transactions ADD COLUMN modal INT NOT NULL DEFAULT 0 AFTER pemasukan");
    }
    $pdo->exec("CREATE TABLE IF NOT EXISTS expenses (
        id INT AUTO_INCREMENT PRIMARY KEY,
        tanggal DATE NOT NULL,
        kategori VARCHAR(40) NOT NULL,
        keterangan VARCHAR(255) NOT NULL,
        jumlah INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_tanggal (tanggal)
    ) ENGINE=InnoDB");
    $pdo->exec("CREATE TABLE IF NOT EXISTS settings (
        k VARCHAR(50) PRIMARY KEY,
        v TEXT NOT NULL
    ) ENGINE=InnoDB");
}
