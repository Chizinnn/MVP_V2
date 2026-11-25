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
            card_number VARCHAR(64) DEFAULT '',
            card_expiry VARCHAR(16) DEFAULT '',
            role VARCHAR(20) NOT NULL DEFAULT 'customer',
            password_hash VARCHAR(255) NOT NULL,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            activation_token VARCHAR(128) DEFAULT '',
            reset_token VARCHAR(128) DEFAULT '',
            reset_expires_at VARCHAR(64) DEFAULT '',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_phone (phone)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    // Tự động nâng cấp cột role & index phone cho bảng users nếu DB đã tồn tại từ trước
    $roleCol = $pdo->query("SHOW COLUMNS FROM users LIKE 'role'")->fetch();
    if (!$roleCol) {
        $pdo->exec("ALTER TABLE users ADD COLUMN role VARCHAR(20) NOT NULL DEFAULT 'customer' AFTER card_expiry");
    }
    $phoneIdx = $pdo->query("SHOW INDEX FROM users WHERE Key_name = 'idx_phone'")->fetch();
    if (!$phoneIdx) {
        $pdo->exec("ALTER TABLE users ADD INDEX idx_phone (phone)");
    }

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

    // Tạo bảng locations nếu chưa tồn tại (danh bạ địa điểm nội bộ cho Location Validation US-10)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS locations (
            id INT AUTO_INCREMENT PRIMARY KEY,
            label VARCHAR(255) NOT NULL,
            keywords VARCHAR(255) NOT NULL DEFAULT '',
            is_supported TINYINT(1) NOT NULL DEFAULT 1
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    // Seed dữ liệu địa điểm mẫu nếu chưa có (kiểm tra theo label để tự bổ sung nếu thêm mới)
    $seedLocations = [
        // Airports
        ['Heathrow Airport (LHR)', 'heathrow,lhr,airport,tw6,terminal 2,terminal 3,terminal 4,terminal 5', 1],
        ['Gatwick Airport (LGW)', 'gatwick,lgw,airport,rh6,north terminal,south terminal', 1],
        ['London City Airport (LCY)', 'city airport,lcy,e16,royal docks', 1],
        ['Stansted Airport (STN)', 'stansted,stn,airport,cm24', 1],
        ['Luton Airport (LTN)', 'luton,ltn,airport,lu2', 1],

        // Major Rail & Tube Stations
        ["London King's Cross Station", "kings cross,king's cross,st pancras,n1c,station", 1],
        ['St Pancras International Station', 'st pancras,eurostar,n1c,kings cross,station', 1],
        ['London Euston Station', 'euston,euston station,nw1,station', 1],
        ['London Paddington Station', 'paddington,paddington station,w2,heathrow express,station', 1],
        ['London Victoria Station', 'victoria,victoria station,sw1v,station', 1],
        ['London Waterloo Station', 'waterloo,waterloo station,se1,station', 1],
        ['London Liverpool Street Station', 'liverpool street,ec2m,station,city', 1],
        ['London Bridge Station', 'london bridge,se1,shard,station', 1],
        ['London Marylebone Station', 'marylebone,nw1,station', 1],
        ['Charing Cross Station', 'charing cross,wc2n,strand,station', 1],

        // Hotels
        ['The Savoy, Strand, London', 'savoy,the savoy,strand,wc2r,charing cross,hotel', 1],
        ['The Ritz London, Piccadilly', 'ritz,the ritz,piccadilly,w1j,mayfair,hotel', 1],
        ["Claridge's, Mayfair, London", "claridges,claridge's,mayfair,brook street,w1k,hotel", 1],
        ['The Langham, Portland Place, London', 'langham,the langham,portland place,w1b,regent street,hotel', 1],
        ['Shangri-La The Shard, London', 'shangri-la,the shard,shard,london bridge,se1,hotel', 1],
        ['Rosewood London, High Holborn', 'rosewood,high holborn,holborn,wc1v,hotel', 1],
        ['Four Seasons Hotel London at Tower Bridge', 'four seasons,tower bridge,ec3n,city,hotel', 1],

        // Landmarks & Districts
        ['Canary Wharf, London', 'canary wharf,e14,docklands', 1],
        ['Oxford Street, London', 'oxford street,w1c,w1d,west end,central london', 1],
        ['10 Downing Street, Westminster, London', 'downing street,westminster,sw1a,central london', 1],
        ['221B Baker Street, London', 'baker street,nw1,marylebone', 1],
        ['Buckingham Palace, Westminster, London', 'buckingham palace,sw1a,westminster,the mall', 1],
        ['Tower of London, EC3N', 'tower of london,tower hill,ec3n,city', 1],
        ['Trafalgar Square, London', 'trafalgar square,wc2n,central london', 1],
        ['Piccadilly Circus, London', 'piccadilly circus,w1j,soho,west end', 1],
        ['Covent Garden, London', 'covent garden,wc2e,west end', 1],
        ['Soho, London', 'soho,w1f,west end,central london', 1],
        ['Harrods, Knightsbridge, London', 'harrods,knightsbridge,sw1x,brompton', 1],
        ['South Kensington, London', 'south kensington,kensington,sw7', 1],
        ['Greenwich, London', 'greenwich,se10,cutty sark', 1],
        ['Stratford, London', 'stratford,olympic park,e20,westfield', 1],
        ['Wimbledon, London', 'wimbledon,sw19', 1],
        ['Camden Town, London', 'camden,camden town,nw1', 1],

        // Outside supported London area (for testing AC3)
        ['Manchester Piccadilly Station', 'manchester,piccadilly,m1', 0],
        ['Birmingham New Street Station', 'birmingham,new street,b2', 0],
        ['Edinburgh Waverley Station', 'edinburgh,waverley,eh1', 0],
        ['Liverpool Lime Street Station', 'liverpool,lime street,l1', 0],
        ['Leeds Railway Station', 'leeds,ls1', 0],
        ['Bristol Temple Meads Station', 'bristol,temple meads,bs1', 0],
    ];

    // Kiểm tra từng địa điểm, nếu chưa có trong bảng thì mới thêm vào
    $checkLocStmt = $pdo->prepare("SELECT id FROM locations WHERE label = ? LIMIT 1");
    $insertLocStmt = $pdo->prepare("INSERT INTO locations (label, keywords, is_supported) VALUES (?, ?, ?)");
    foreach ($seedLocations as $loc) {
        $checkLocStmt->execute([$loc[0]]);
        if (!$checkLocStmt->fetch()) {
            $insertLocStmt->execute($loc);
        }
    }

    // Tự động tạo tài khoản Demo (demo@ecar.co.uk / password123) và Staff (staff@ecar.co.uk / password123) nếu chưa có trong MySQL
    $demoAccounts = [
        [
            'Oliver Bennett',
            'demo@ecar.co.uk',
            '+44 7700 900123',
            '221B Baker Street, London',
            '1995-05-15',
            '4242',
            '12/28',
            'customer',
        ],
        [
            'Sophia Clarke',
            'fail@ecar.co.uk',
            '+44 7700 900456',
            '10 Downing Street, Westminster, London',
            '1992-08-20',
            '0002',
            '01/27',
            'customer',
        ],
        [
            'Liam Carter',
            'staff@ecar.co.uk',
            '020 7946 0990',
            'ECAR Call Centre, Canary Wharf, London',
            '1990-01-10',
            '',
            '',
            'staff',
        ],
    ];
    $checkDemo = $pdo->prepare("SELECT id, role FROM users WHERE email = ? LIMIT 1");
    $demoStmt = $pdo->prepare("
        INSERT INTO users (full_name, email, phone, address, dob, card_number, card_expiry, role, password_hash, is_active)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1)
    ");
    $syncRoleStmt = $pdo->prepare("UPDATE users SET role = ? WHERE id = ?");
    foreach ($demoAccounts as $acc) {
        $checkDemo->execute([$acc[1]]);
        $existingAcc = $checkDemo->fetch();
        if (!$existingAcc) {
            $demoStmt->execute([
                $acc[0],
                $acc[1],
                $acc[2],
                $acc[3],
                $acc[4],
                $acc[5],
                $acc[6],
                $acc[7],
                password_hash('password123', PASSWORD_DEFAULT),
            ]);
        } elseif (($existingAcc['role'] ?? 'customer') !== $acc[7]) {
            $syncRoleStmt->execute([$acc[7], $existingAcc['id']]);
        }
    }

    return $pdo;
}
