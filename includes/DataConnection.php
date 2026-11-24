<?php
/**
 * Tầng 1: Kết nối Database (MySQL qua PDO - XAMPP)
 * Tự động tạo các bảng users và bookings trong database ecar_mvp nếu chưa có.
 */

function getDbConnection()
{
    $host = '127.0.0.1';
    $port = '3306';
    $dbName = 'ecar_mvp';
    $username = 'root';
    $password = '';

    $dsn = "mysql:host={$host};port={$port};dbname={$dbName};charset=utf8mb4";
    $pdo = new PDO($dsn, $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    // Tạo bảng users nếu chưa tồn tại
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            full_name VARCHAR(255) NOT NULL,
            email VARCHAR(255) NOT NULL UNIQUE,
            phone VARCHAR(50) DEFAULT '',
            address VARCHAR(255) DEFAULT '',
            dob VARCHAR(32) DEFAULT '',
            postcode VARCHAR(32) DEFAULT '',
            card_number VARCHAR(64) DEFAULT '',
            card_expiry VARCHAR(16) DEFAULT '',
            password_hash VARCHAR(255) NOT NULL,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            activation_token VARCHAR(128) DEFAULT '',
            reset_token VARCHAR(128) DEFAULT '',
            reset_expires_at VARCHAR(64) DEFAULT '',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    // Tạo bảng bookings nếu chưa tồn tại (hỗ trợ khóa xe 10 phút khi thanh toán gặp sự cố)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS bookings (
            id INT AUTO_INCREMENT PRIMARY KEY,
            ref VARCHAR(32) NOT NULL UNIQUE,
            user_id INT NOT NULL DEFAULT 0,
            user_email VARCHAR(255) NOT NULL DEFAULT '',
            car_id VARCHAR(64) NOT NULL DEFAULT '',
            type VARCHAR(100) NOT NULL DEFAULT '',
            service_title VARCHAR(255) NOT NULL DEFAULT '',
            pickup VARCHAR(255) NOT NULL DEFAULT '',
            dropoff VARCHAR(255) NOT NULL DEFAULT '',
            pickup_at VARCHAR(32) NOT NULL DEFAULT '',
            return_at VARCHAR(32) NOT NULL DEFAULT '',
            schedule VARCHAR(255) NOT NULL DEFAULT '',
            duration_label VARCHAR(100) NOT NULL DEFAULT '',
            vehicle_type VARCHAR(255) NOT NULL DEFAULT '',
            driver_name VARCHAR(255) NOT NULL DEFAULT '',
            driver_vehicle VARCHAR(255) NOT NULL DEFAULT '',
            payment_method VARCHAR(100) NOT NULL DEFAULT '',
            total_payable DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            status VARCHAR(32) NOT NULL DEFAULT 'CONFIRMED',
            status_label VARCHAR(255) NOT NULL DEFAULT '',
            locked_until DATETIME NULL DEFAULT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_car_status (car_id, status),
            INDEX idx_user_id (user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    // Tự động tạo tài khoản Demo (demo@ecar.co.uk / password123) nếu chưa có trong MySQL
    $checkDemo = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
    $checkDemo->execute(['demo@ecar.co.uk']);
    if (!$checkDemo->fetch()) {
        $demoStmt = $pdo->prepare("
            INSERT INTO users (full_name, email, phone, address, dob, postcode, card_number, card_expiry, password_hash, is_active)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1)
        ");
        $demoStmt->execute([
            'Oliver Bennett',
            'demo@ecar.co.uk',
            '+44 7700 900123',
            '221B Baker Street, London',
            '1995-05-15',
            'NW1 6XE',
            '4242',
            '12/28',
            password_hash('password123', PASSWORD_DEFAULT),
        ]);
    }

    return $pdo;
}
