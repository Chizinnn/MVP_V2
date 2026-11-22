<?php
/**
 * Tầng 1: Kết nối Database (SQLite qua PDO)
 * Tự động tạo file database và bảng users (kèm cột dob) nếu chưa có.
 */

function getDbConnection()
{
    $dbPath = __DIR__ . '/ecar.sqlite';
    $pdo = new PDO('sqlite:' . $dbPath);

    // Bật báo lỗi dạng Exception và trả kết quả dạng mảng kết hợp
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    // Tạo bảng users nếu chưa tồn tại (có sẵn cột dob để lưu ngày sinh)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            full_name TEXT NOT NULL,
            email TEXT NOT NULL UNIQUE,
            phone TEXT DEFAULT '',
            dob TEXT DEFAULT '',
            postcode TEXT DEFAULT '',
            password_hash TEXT NOT NULL,
            is_active INTEGER NOT NULL DEFAULT 1,
            activation_token TEXT DEFAULT '',
            reset_token TEXT DEFAULT '',
            reset_expires_at TEXT DEFAULT '',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )
    ");

    // Migration an toàn cho DB cũ chưa có các cột mới
    $existingCols = [];
    foreach ($pdo->query("PRAGMA table_info(users)")->fetchAll() as $col) {
        $existingCols[$col['name']] = true;
    }

    $migrations = [
        'postcode' => "ALTER TABLE users ADD COLUMN postcode TEXT DEFAULT ''",
        'is_active' => "ALTER TABLE users ADD COLUMN is_active INTEGER NOT NULL DEFAULT 1",
        'activation_token' => "ALTER TABLE users ADD COLUMN activation_token TEXT DEFAULT ''",
        'reset_token' => "ALTER TABLE users ADD COLUMN reset_token TEXT DEFAULT ''",
        'reset_expires_at' => "ALTER TABLE users ADD COLUMN reset_expires_at TEXT DEFAULT ''",
    ];

    foreach ($migrations as $colName => $sql) {
        if (!isset($existingCols[$colName])) {
            $pdo->exec($sql);
        }
    }

    return $pdo;
}
