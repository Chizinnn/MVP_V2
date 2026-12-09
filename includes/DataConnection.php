<?php
/**
 * Database Connection & Schema Bootstrap (MySQL via PDO).
 * Creates and migrates core tables (users, bookings, locations, cars, drivers) on demand.
 */

/**
 * Return a configured PDO connection and ensure core schema and seed data exist.
 *
 * @return PDO
 */
function getDbConnection()
{
    $host = '127.0.0.1';
    $port = '3306';
    // Allow overriding the target database via ECAR_DB_NAME for isolated testing (default: ecar_mvp).
    $dbName = getenv('ECAR_DB_NAME') ?: 'ecar_mvp';
    $username = 'root';
    $password = '';

    $dsn = "mysql:host={$host};port={$port};dbname={$dbName};charset=utf8mb4";
    $pdo = new PDO($dsn, $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    // Create users table if missing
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

    // Backfill role column and phone index for pre-existing users tables
    $roleCol = $pdo->query("SHOW COLUMNS FROM users LIKE 'role'")->fetch();
    if (!$roleCol) {
        $pdo->exec("ALTER TABLE users ADD COLUMN role VARCHAR(20) NOT NULL DEFAULT 'customer' AFTER card_expiry");
    }
    $phoneIdx = $pdo->query("SHOW INDEX FROM users WHERE Key_name = 'idx_phone'")->fetch();
    if (!$phoneIdx) {
        $pdo->exec("ALTER TABLE users ADD INDEX idx_phone (phone)");
    }

    // Create bookings table if missing (supports 10-minute payment hold via locked_until)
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
            addons_json TEXT NULL DEFAULT NULL,
            status VARCHAR(32) NOT NULL DEFAULT 'CONFIRMED',
            status_label VARCHAR(255) NOT NULL DEFAULT '',
            locked_until DATETIME NULL DEFAULT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_car_status (car_id, status),
            INDEX idx_user_id (user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    // Backfill addons_json column for pre-existing bookings tables
    $addonsCol = $pdo->query("SHOW COLUMNS FROM bookings LIKE 'addons_json'")->fetch();
    if (!$addonsCol) {
        $pdo->exec("ALTER TABLE bookings ADD COLUMN addons_json TEXT NULL DEFAULT NULL AFTER total_payable");
    }

    // [US-12b AC2] Passenger count captured on Call Centre phone bookings (0 = not recorded)
    $passengersCol = $pdo->query("SHOW COLUMNS FROM bookings LIKE 'passengers'")->fetch();
    if (!$passengersCol) {
        $pdo->exec("ALTER TABLE bookings ADD COLUMN passengers INT NOT NULL DEFAULT 0 AFTER addons_json");
    }

    // [US-10] Create locations directory table for pick-up/drop-off service area validation
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS locations (
            id INT AUTO_INCREMENT PRIMARY KEY,
            label VARCHAR(255) NOT NULL,
            keywords VARCHAR(255) NOT NULL DEFAULT '',
            is_supported TINYINT(1) NOT NULL DEFAULT 1
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    // Seed sample locations (missing entries are appended by label)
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

    // Insert any seed locations not yet present in the table
    $checkLocStmt = $pdo->prepare("SELECT id FROM locations WHERE label = ? LIMIT 1");
    $insertLocStmt = $pdo->prepare("INSERT INTO locations (label, keywords, is_supported) VALUES (?, ?, ?)");
    foreach ($seedLocations as $loc) {
        $checkLocStmt->execute([$loc[0]]);
        if (!$checkLocStmt->fetch()) {
            $insertLocStmt->execute($loc);
        }
    }

    // Seed default demo customer, payment-failure customer, and staff accounts if missing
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
                password_hash('Password123@', PASSWORD_DEFAULT),
            ]);
        } elseif (($existingAcc['role'] ?? 'customer') !== $acc[7]) {
            $syncRoleStmt->execute([$acc[7], $existingAcc['id']]);
        }
    }

    // Create cars table with service classification (self_drive, chauffeur, or both)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS cars (
            id VARCHAR(64) PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            category VARCHAR(32) NOT NULL,
            class_code VARCHAR(32) NOT NULL,
            class_badge VARCHAR(64) DEFAULT '',
            service_type ENUM('self_drive', 'chauffeur', 'both') NOT NULL DEFAULT 'both',
            seats INT NOT NULL DEFAULT 4,
            boot_litres INT NOT NULL DEFAULT 500,
            fuel_type VARCHAR(64) NOT NULL DEFAULT 'Hybrid / Petrol',
            transmission VARCHAR(32) NOT NULL DEFAULT 'Automatic',
            registration_plate VARCHAR(20) NOT NULL DEFAULT '',
            colour VARCHAR(32) NOT NULL DEFAULT 'Obsidian Black',
            rating DECIMAL(3,2) NOT NULL DEFAULT 4.80,
            gross_price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            chauffeur_price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            description TEXT,
            amenities TEXT,
            image_url VARCHAR(500) NOT NULL DEFAULT '',
            tags VARCHAR(255) DEFAULT '',
            status ENUM('Available', 'Maintenance', 'Deactivated') NOT NULL DEFAULT 'Available',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_service_status (service_type, status),
            INDEX idx_category (category)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    // Backfill boot_litres column (replaces legacy bag count with litre capacity)
    $bootCol = $pdo->query("SHOW COLUMNS FROM cars LIKE 'boot_litres'")->fetch();
    if (!$bootCol) {
        $pdo->exec("ALTER TABLE cars ADD COLUMN boot_litres INT NOT NULL DEFAULT 500 AFTER seats");
        require __DIR__ . '/vehicles.php';
        $syncBootStmt = $pdo->prepare("UPDATE cars SET boot_litres = ? WHERE id = ?");
        foreach ($vehicles as $v) {
            if (isset($v['bootLitres'])) {
                $syncBootStmt->execute([(int) $v['bootLitres'], $v['id']]);
            }
        }
    }

    // [US-09a AC2/AC5] Backfill vehicle rating column and default fleet ratings
    $ratingCol = $pdo->query("SHOW COLUMNS FROM cars LIKE 'rating'")->fetch();
    if (!$ratingCol) {
        $pdo->exec("ALTER TABLE cars ADD COLUMN rating DECIMAL(3,2) NOT NULL DEFAULT 4.80 AFTER colour");
        $defaultCarRatings = [
            'polestar-2'                => 4.96,
            'mercedes-s-class'          => 4.98,
            'bmw-7-series'              => 4.95,
            'range-rover-autobiography' => 4.94,
            'tesla-model-y'             => 4.92,
            'bmw-i5-edrive'             => 4.91,
            'lexus-es-300h'             => 4.90,
            'mercedes-e-class'          => 4.89,
            'mercedes-v-class'          => 4.88,
            'tesla-model-3'             => 4.87,
            'audi-a6-avant'             => 4.86,
            'bmw-5-series'              => 4.85,
            'volvo-v90'                 => 4.85,
            'mercedes-eqv'              => 4.84,
            'kia-ev6'                   => 4.83,
            'vw-multivan'               => 4.82,
            'mercedes-c-estate'         => 4.81,
            'hyundai-staria'            => 4.79,
            'toyota-camry'              => 4.78,
            'skoda-superb'              => 4.77,
            'bmw-3-touring'             => 4.76,
            'audi-a4-sline'             => 4.75,
            'vw-passat-estate'          => 4.74,
            'ford-tourneo'              => 4.72,
        ];
        $updRatingStmt = $pdo->prepare("UPDATE cars SET rating = ? WHERE id = ?");
        foreach ($defaultCarRatings as $cId => $cRating) {
            $updRatingStmt->execute([$cRating, $cId]);
        }
    }

    // Create drivers table (one assigned chauffeur profile per chauffeur-capable vehicle)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS drivers (
            id INT AUTO_INCREMENT PRIMARY KEY,
            car_id VARCHAR(64) NOT NULL UNIQUE,
            full_name VARCHAR(255) NOT NULL,
            phone VARCHAR(50) NOT NULL DEFAULT '',
            tfl_badge_no VARCHAR(50) NOT NULL DEFAULT '',
            tfl_expiry DATE NULL,
            experience_years INT NOT NULL DEFAULT 5,
            languages VARCHAR(128) NOT NULL DEFAULT 'English',
            rating DECIMAL(3,2) NOT NULL DEFAULT 4.90,
            bio VARCHAR(255) DEFAULT '',
            status ENUM('Available', 'En-route', 'Busy', 'Off-duty', 'Suspended') NOT NULL DEFAULT 'Available',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_drivers_car FOREIGN KEY (car_id) REFERENCES cars(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    // Seed the 24-vehicle fleet when the cars table is empty
    $carCount = (int) $pdo->query("SELECT COUNT(*) FROM cars")->fetchColumn();
    if ($carCount === 0) {
        require __DIR__ . '/vehicles.php';

        $carMeta = [
            'toyota-camry'              => ['self_drive', 'LD24 CAM', 'Pearl White',     'Hybrid'],
            'skoda-superb'              => ['self_drive', 'LN73 SUP', 'Graphite Grey',   'Petrol'],
            'bmw-5-series'              => ['both',       'LD24 BMW', 'Carbon Black',    'Mild Hybrid'],
            'mercedes-e-class'          => ['chauffeur',  'LN24 ECH', 'Obsidian Black',  'Mild Hybrid'],
            'vw-passat-estate'          => ['self_drive', 'LA73 PAS', 'Reflex Silver',   'Diesel / Hybrid'],
            'audi-a6-avant'             => ['both',       'LC24 AUD', 'Mythos Black',    'Mild Hybrid'],
            'volvo-v90'                 => ['self_drive', 'LP73 VLV', 'Denim Blue',      'Plug-in Hybrid'],
            'mercedes-v-class'          => ['chauffeur',  'LN24 VCL', 'Obsidian Black',  'Diesel'],
            'ford-tourneo'              => ['both',       'LD73 FRD', 'Magnetic Grey',   'Diesel'],
            'vw-multivan'               => ['both',       'LA24 MVN', 'Deep Black',      'Plug-in Hybrid'],
            'tesla-model-y'             => ['both',       'EV24 TMY', 'Midnight Silver', '100% Electric'],
            'tesla-model-3'             => ['self_drive', 'EV24 TM3', 'Pearl White',     '100% Electric'],
            'kia-ev6'                   => ['self_drive', 'EV73 KIA', 'Runway Red',      '100% Electric'],
            'mercedes-eqv'              => ['chauffeur',  'EV24 EQV', 'Obsidian Black',  '100% Electric'],
            'mercedes-s-class'          => ['chauffeur',  'LN24 VIP', 'Obsidian Black',  'Mild Hybrid'],
            'lexus-es-300h'             => ['both',       'LD24 LEX', 'Sonic Titanium',  'Self-Charging Hybrid'],
            'audi-a4-sline'             => ['self_drive', 'LC73 A4S', 'Daytona Grey',    'Petrol'],
            'bmw-3-touring'             => ['self_drive', 'LD73 B3T', 'Alpine White',    'Petrol / Hybrid'],
            'mercedes-c-estate'         => ['both',       'LN73 CES', 'Selenite Grey',   'Mild Hybrid'],
            'hyundai-staria'            => ['both',       'LA24 STR', 'Abyss Black',     'Hybrid'],
            'polestar-2'                => ['self_drive', 'EV73 PLS', 'Magnesium',       '100% Electric'],
            'bmw-i5-edrive'             => ['both',       'EV24 BI5', 'Sapphire Black',  '100% Electric'],
            'bmw-7-series'              => ['chauffeur',  'LN24 B7S', 'Black Sapphire',  'Mild Hybrid'],
            'range-rover-autobiography' => ['chauffeur',  'LN24 RRA', 'Santorini Black', 'Plug-in Hybrid'],
        ];

        $insertCarStmt = $pdo->prepare("
            INSERT INTO cars (
                id, name, category, class_code, class_badge, service_type,
                seats, boot_litres, fuel_type, transmission, registration_plate, colour,
                gross_price, chauffeur_price, description, amenities, image_url, tags, status
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Automatic', ?, ?, ?, ?, ?, ?, ?, ?, 'Available')
        ");

        foreach ($vehicles as $v) {
            $id = $v['id'];
            $meta = $carMeta[$id] ?? ['both', 'LD24 ECV', 'Obsidian Black', 'Hybrid'];
            $serviceType = $meta[0];
            $gross = (float) $v['grossPrice'];
            $chauffeurPrice = isset($v['chauffeurPrice'])
                ? (float) $v['chauffeurPrice']
                : (($serviceType === 'chauffeur') ? $gross : ($gross + 40.00));
            $amenities = ($serviceType === 'self_drive')
                ? 'Unlimited UK Mileage,24/7 Roadside Recovery,ULEZ Exempt'
                : 'TFL PHV Chauffeur,Fuel & Congestion Included,Flight Tracking,45m Free Airport Wait,Onboard Wi-Fi & Water';

            $insertCarStmt->execute([
                $id,
                $v['name'],
                $v['category'],
                $v['classCode'],
                $v['classBadge'] ?? '',
                $serviceType,
                (int) $v['seats'],
                (int) ($v['bootLitres'] ?? 500),
                $meta[3],
                $meta[1],
                $meta[2],
                $gross,
                $chauffeurPrice,
                $v['desc'] ?? '',
                $amenities,
                $v['image'] ?? '',
                implode(',', $v['tags'] ?? []),
            ]);
        }
    } else {
        // [US-11b] Sync hourly rates on databases previously seeded with daily rates
        $camryPrice = $pdo->query("SELECT gross_price FROM cars WHERE id = 'toyota-camry' LIMIT 1")->fetchColumn();
        if ($camryPrice !== false && (float) $camryPrice > 25.00) {
            require __DIR__ . '/vehicles.php';
            $updatePriceStmt = $pdo->prepare("UPDATE cars SET gross_price = ?, chauffeur_price = ? WHERE id = ?");
            foreach ($vehicles as $v) {
                $gross = (float) $v['grossPrice'];
                $chauffeurPrice = isset($v['chauffeurPrice']) ? (float) $v['chauffeurPrice'] : ($gross + 40.00);
                $updatePriceStmt->execute([$gross, $chauffeurPrice, $v['id']]);
            }
        }
    }

    // Seed chauffeur driver profiles for vehicles supporting chauffeur service
    $driverCount = (int) $pdo->query("SELECT COUNT(*) FROM drivers")->fetchColumn();
    if ($driverCount === 0) {
        $seedDrivers = [
            ['mercedes-s-class',          'Arthur Pendelton',   '+44 7700 901001', 'TFL-PHV-88412', '2028-09-30', 12, 'English, French',        4.98, 'Senior VIP chauffeur specialising in Heathrow Private Jet & Mayfair transfers.'],
            ['bmw-7-series',              'Marcus Vance',       '+44 7700 901002', 'TFL-PHV-88419', '2028-06-15', 10, 'English, German',        4.96, 'Executive diplomatic chauffeur with advanced defensive driving certification.'],
            ['range-rover-autobiography', 'Sebastian Thorne',   '+44 7700 901003', 'TFL-PHV-88425', '2028-11-20', 11, 'English',                4.97, 'Flagship SUV specialist for long-distance estates, Ascot, and Cotswolds hires.'],
            ['mercedes-e-class',          'James Whitaker',     '+44 7700 901004', 'TFL-PHV-88431', '2028-04-12', 8,  'English',                4.92, 'Corporate Canary Wharf & City of London business transfer specialist.'],
            ['mercedes-v-class',          'Daniel Okafor',      '+44 7700 901005', 'TFL-PHV-88440', '2028-08-01', 9,  'English',                4.94, 'Group & family airport Meet & Greet specialist with luggage assistance.'],
            ['mercedes-eqv',              'Noah Lindqvist',     '+44 7700 901006', 'TFL-PHV-88452', '2028-10-18', 7,  'English, Swedish',       4.91, 'Zero-emission electric MPV chauffeur for Central London corporate groups.'],
            ['bmw-5-series',              'Harrison Cole',      '+44 7700 901007', 'TFL-PHV-88463', '2028-03-22', 6,  'English',                4.89, 'Punctual executive saloon chauffeur for West End hotels and stations.'],
            ['audi-a6-avant',             'Thomas Gallagher',   '+44 7700 901008', 'TFL-PHV-88470', '2028-07-11', 7,  'English',                4.88, 'Estate transfer specialist for international arrivals with heavy luggage.'],
            ['ford-tourneo',              'Callum Reid',        '+44 7700 901009', 'TFL-PHV-88481', '2028-05-05', 8,  'English',                4.87, '8-seater tour and large-group airport transfer chauffeur.'],
            ['vw-multivan',               'Ethan Brooks',       '+44 7700 901010', 'TFL-PHV-88492', '2028-12-01', 6,  'English, Spanish',       4.90, 'Family-friendly MPV chauffeur with child seat fitting expertise.'],
            ['tesla-model-y',             'Lucas Sterling',     '+44 7700 901011', 'TFL-PHV-88504', '2028-09-14', 5,  'English',                4.91, 'Eco-fleet EV specialist for ULEZ Central London & Gatwick transfers.'],
            ['lexus-es-300h',             'Kenji Takahashi',    '+44 7700 901012', 'TFL-PHV-88515', '2028-11-08', 9,  'English, Japanese',      4.95, 'Quiet hybrid executive chauffeur praised for smooth City commutes.'],
            ['mercedes-c-estate',         'Oliver Grant',       '+44 7700 901013', 'TFL-PHV-88522', '2028-02-28', 6,  'English',                4.86, 'Reliable estate chauffeur for hotel-to-airport luggage transfers.'],
            ['hyundai-staria',            'Samuel Hughes',      '+44 7700 901014', 'TFL-PHV-88539', '2028-06-30', 7,  'English, Welsh',         4.89, 'Panoramic 7-seater lounge chauffeur for London sightseeing & daily hire.'],
            ['bmw-i5-edrive',             'Alexander Bennett',  '+44 7700 901015', 'TFL-PHV-88547', '2028-10-05', 8,  'English, French',        4.93, 'All-electric executive chauffeur for VIP daily hire and corporate roadshows.'],
        ];

        $insertDriverStmt = $pdo->prepare("
            INSERT INTO drivers (
                car_id, full_name, phone, tfl_badge_no, tfl_expiry,
                experience_years, languages, rating, bio, status
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Available')
        ");

        foreach ($seedDrivers as $d) {
            $insertDriverStmt->execute($d);
        }
    }

    return $pdo;
}
