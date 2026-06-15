<?php
header('Content-Type: text/plain');

$host = 'localhost';
$user = 'root';
$pass = '';

echo "=== Memulai Setup Database Qais Studio Baru ===\n\n";

try {
    $conn = new PDO("mysql:host=$host;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    
    // Create database
    $conn->exec("CREATE DATABASE IF NOT EXISTS qais_studio CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;");
    echo "[OK] Database 'qais_studio' berhasil dibuat/ditemukan.\n";
    
    $conn->exec("USE qais_studio;");
    
    // Drop tables to recreate with new schema
    $conn->exec("SET FOREIGN_KEY_CHECKS = 0;");
    $conn->exec("DROP TABLE IF EXISTS bookings;");
    $conn->exec("DROP TABLE IF EXISTS messages;");
    $conn->exec("DROP TABLE IF EXISTS packages;");
    $conn->exec("DROP TABLE IF EXISTS users;");
    $conn->exec("SET FOREIGN_KEY_CHECKS = 1;");
    echo "[OK] Tabel lama dibersihkan.\n";

    // 1. Create users table
    $sql_users = "CREATE TABLE users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        role ENUM('admin', 'customer', 'leader') NOT NULL DEFAULT 'customer',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
    $conn->exec($sql_users);
    echo "[OK] Tabel 'users' berhasil dibuat.\n";
    
    // 2. Create packages table
    $sql_packages = "CREATE TABLE packages (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL UNIQUE,
        price INT NOT NULL,
        description TEXT NOT NULL,
        features TEXT NOT NULL,
        is_best_seller TINYINT(1) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
    $conn->exec($sql_packages);
    echo "[OK] Tabel 'packages' berhasil dibuat.\n";
    
    // 3. Create messages table
    $sql_messages = "CREATE TABLE messages (
        id INT AUTO_INCREMENT PRIMARY KEY,
        sender_id INT NOT NULL,
        receiver_id INT NOT NULL,
        message TEXT NOT NULL,
        is_read TINYINT(1) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
    $conn->exec($sql_messages);
    echo "[OK] Tabel 'messages' berhasil dibuat.\n";
    
    // 4. Create bookings table
    $sql_bookings = "CREATE TABLE bookings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        customer_id INT NOT NULL,
        package_id INT NOT NULL,
        booking_date DATE NOT NULL,
        address VARCHAR(255) DEFAULT NULL,
        status ENUM('Menunggu', 'Sedang Diproses', 'Selesai', 'Batal') NOT NULL DEFAULT 'Menunggu',
        payment_proof VARCHAR(255) DEFAULT NULL,
        payment_status ENUM('Belum Bayar', 'DP Terverifikasi', 'Lunas Terverifikasi') NOT NULL DEFAULT 'Belum Bayar',
        amount_paid INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (customer_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (package_id) REFERENCES packages(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
    $conn->exec($sql_bookings);
    echo "[OK] Tabel 'bookings' berhasil dibuat.\n";
    
    // Seed Users
    $seed_users = [
        ['admin', password_hash('admin123', PASSWORD_DEFAULT), 'admin'],
        ['rafly', password_hash('hidayat2026', PASSWORD_DEFAULT), 'customer'],
        ['qais', password_hash('studio', PASSWORD_DEFAULT), 'customer'],
        ['leader', password_hash('pimpinan123', PASSWORD_DEFAULT), 'leader']
    ];
    $stmt = $conn->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
    foreach ($seed_users as $u) {
        $stmt->execute($u);
        echo "[OK] User '{$u[0]}' ({$u[2]}) ditambahkan.\n";
    }

    // Seed Packages
    $seed_packages = [
        ['Paket Basic', 350000, 'Sesi foto cepat untuk kebutuhan profil minimalis.', 'Sesi foto 1 Jam,15 Foto Edit Premium,Semua File Original,Maksimal 3 Orang', 0],
        ['Paket Pre-Wedding', 1500000, 'Abadikan momen romantis bersama pasangan Anda dengan MUA.', 'Sesi foto 4 Jam (Outdoor/Studio),50 Foto Edit Premium,Cetak Kanvas 40x60 cm,Make-Up Artist (MUA)', 1],
        ['Paket Wisuda', 500000, 'Rayakan kelulusan Anda bersama keluarga tercinta.', 'Sesi foto 2 Jam,25 Foto Edit Premium,Cetak 4R (10 Lembar),Maksimal 5 Orang (Keluarga)', 0]
    ];
    $stmt_p = $conn->prepare("INSERT INTO packages (name, price, description, features, is_best_seller) VALUES (?, ?, ?, ?, ?)");
    foreach ($seed_packages as $p) {
        $stmt_p->execute($p);
        echo "[OK] Paket '{$p[0]}' ditambahkan.\n";
    }

    // Seed Bookings
    $uid_rafly = $conn->query("SELECT id FROM users WHERE username = 'rafly'")->fetchColumn();
    $uid_qais = $conn->query("SELECT id FROM users WHERE username = 'qais'")->fetchColumn();
    $p_basic = $conn->query("SELECT id FROM packages WHERE name = 'Paket Basic'")->fetchColumn();
    $p_prewed = $conn->query("SELECT id FROM packages WHERE name = 'Paket Pre-Wedding'")->fetchColumn();
    $p_wisuda = $conn->query("SELECT id FROM packages WHERE name = 'Paket Wisuda'")->fetchColumn();

    if ($uid_rafly && $uid_qais && $p_basic && $p_prewed && $p_wisuda) {
        $seed_bookings = [
            // customer_id, package_id, booking_date, address, status, payment_status, amount_paid, created_at
            [$uid_rafly, $p_prewed, date('Y-m-d', strtotime('+3 days')), 'Jl. Mawar No. 12, Bekasi Barat', 'Sedang Diproses', 'DP Terverifikasi', 500000, date('Y-m-d H:i:s', strtotime('-1 days'))],
            [$uid_qais, $p_wisuda, date('Y-m-d', strtotime('+7 days')), 'Jl. Melati Raya Blok C5, Bekasi Timur', 'Menunggu', 'Belum Bayar', 0, date('Y-m-d H:i:s')],
            [$uid_rafly, $p_basic, date('Y-m-d', strtotime('-5 days')), 'Jl. Mawar No. 12, Bekasi Barat', 'Selesai', 'Lunas Terverifikasi', 350000, date('Y-m-d H:i:s', strtotime('-10 days'))],
            [$uid_qais, $p_basic, date('Y-m-d', strtotime('-15 days')), 'Jl. Melati Raya Blok C5, Bekasi Timur', 'Selesai', 'Lunas Terverifikasi', 350000, date('Y-m-d H:i:s', strtotime('-20 days'))]
        ];
        
        $stmt_b = $conn->prepare("INSERT INTO bookings (customer_id, package_id, booking_date, address, status, payment_status, amount_paid, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        foreach ($seed_bookings as $b) {
            $stmt_b->execute($b);
            echo "[OK] Booking sampel ditambahkan.\n";
        }
    }
    
    echo "\n=== Setup Database Baru Selesai dengan Sukses! ===\n";
    
} catch (PDOException $e) {
    echo "[ERROR] Setup gagal: " . $e->getMessage() . "\n";
}
?>
