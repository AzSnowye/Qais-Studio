<?php
session_start();
require_once 'config.php';

// Authentication Check: Must be admin
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit;
}

$admin_username = $_SESSION['username'];
$admin_id = $_SESSION['user_id'];

// API Actions
if (isset($_GET['action'])) {
    header('Content-Type: application/json');
    
    // GET CUSTOMERS
    if ($_GET['action'] === 'get_customers') {
        $stmt = $pdo->prepare("
            SELECT u.id, u.username, u.role,
                   (SELECT COUNT(*) FROM bookings b WHERE b.customer_id = u.id AND b.status NOT IN ('Selesai', 'Batal')) as booking_count,
                   (SELECT m.message FROM messages m 
                    WHERE (m.sender_id = u.id AND m.receiver_id = ?) 
                       OR (m.sender_id = ? AND m.receiver_id = u.id)
                    ORDER BY m.created_at DESC LIMIT 1) as last_msg,
                   (SELECT COUNT(*) FROM messages m 
                    WHERE m.sender_id = u.id AND m.receiver_id = ? AND m.is_read = 0) as unread_count
            FROM users u
            WHERE u.role = 'customer' AND u.id != ?
            AND EXISTS (
                SELECT 1 FROM messages m 
                WHERE (m.sender_id = u.id AND m.receiver_id = ?) 
                   OR (m.sender_id = ? AND m.receiver_id = u.id)
            )
            ORDER BY (
                SELECT MAX(m.created_at) FROM messages m 
                WHERE (m.sender_id = u.id AND m.receiver_id = ?) 
                   OR (m.sender_id = ? AND m.receiver_id = u.id)
            ) DESC, u.created_at DESC
        ");
        $stmt->execute([$admin_id, $admin_id, $admin_id, $admin_id, $admin_id, $admin_id, $admin_id, $admin_id]);
        $customers = $stmt->fetchAll();
        echo json_encode(['status' => 'success', 'customers' => $customers]);
        exit;
    }
    
    // GET STATS
    if ($_GET['action'] === 'get_stats') {
        $user_count = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'customer'")->fetchColumn();
        $msg_count = $pdo->query("SELECT COUNT(*) FROM messages")->fetchColumn();
        $booking_count = $pdo->query("SELECT COUNT(*) FROM bookings")->fetchColumn();
        echo json_encode(['status' => 'success', 'users' => $user_count, 'messages' => $msg_count, 'bookings' => $booking_count]);
        exit;
    }

    // GET BOOKINGS
    if ($_GET['action'] === 'get_bookings') {
        $stmt = $pdo->query("
            SELECT b.*, u.username, p.name as package_name 
            FROM bookings b 
            JOIN users u ON b.customer_id = u.id 
            JOIN packages p ON b.package_id = p.id
            ORDER BY b.created_at DESC
        ");
        $bookings = $stmt->fetchAll();
        echo json_encode(['status' => 'success', 'bookings' => $bookings]);
        exit;
    }

    // UPDATE BOOKING STATUS
    if ($_GET['action'] === 'update_booking_status') {
        $booking_id = intval($_POST['booking_id'] ?? 0);
        $status = $_POST['status'] ?? '';
        
        if ($booking_id && in_array($status, ['Menunggu', 'Sedang Diproses', 'Selesai', 'Batal'])) {
            $stmt = $pdo->prepare("UPDATE bookings SET status = ? WHERE id = ?");
            if ($stmt->execute([$status, $booking_id])) {
                echo json_encode(['status' => 'success']);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Gagal mengupdate database']);
            }
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Status atau ID tidak valid']);
        }
        exit;
    }

    // GET PACKAGES
    if ($_GET['action'] === 'get_packages') {
        $stmt = $pdo->query("SELECT * FROM packages ORDER BY price ASC");
        $packages = $stmt->fetchAll();
        echo json_encode(['status' => 'success', 'packages' => $packages]);
        exit;
    }

    // SAVE/UPDATE PACKAGE
    if ($_GET['action'] === 'save_package') {
        $id = intval($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $price = intval($_POST['price'] ?? 0);
        $description = trim($_POST['description'] ?? '');
        $features = trim($_POST['features'] ?? '');
        $is_best_seller = intval($_POST['is_best_seller'] ?? 0);

        if (empty($name) || $price <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'Nama paket dan harga tidak boleh kosong!']);
            exit;
        }

        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE packages SET name = ?, price = ?, description = ?, features = ?, is_best_seller = ? WHERE id = ?");
            $success = $stmt->execute([$name, $price, $description, $features, $is_best_seller, $id]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO packages (name, price, description, features, is_best_seller) VALUES (?, ?, ?, ?, ?)");
            $success = $stmt->execute([$name, $price, $description, $features, $is_best_seller]);
        }

        if ($success) {
            echo json_encode(['status' => 'success']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Gagal menyimpan data paket']);
        }
        exit;
    }

    // DELETE PACKAGE
    if ($_GET['action'] === 'delete_package') {
        $id = intval($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare("DELETE FROM packages WHERE id = ?");
            if ($stmt->execute([$id])) {
                echo json_encode(['status' => 'success']);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Gagal menghapus paket']);
            }
        } else {
            echo json_encode(['status' => 'error', 'message' => 'ID tidak valid']);
        }
        exit;
    }

    // UPDATE BOOKING PAYMENT
    if ($_GET['action'] === 'update_booking_payment') {
        $booking_id = intval($_POST['booking_id'] ?? 0);
        $payment_status = $_POST['payment_status'] ?? '';
        $amount_paid = intval($_POST['amount_paid'] ?? 0);

        if ($booking_id && in_array($payment_status, ['Belum Bayar', 'DP Terverifikasi', 'Lunas Terverifikasi'])) {
            $stmt = $pdo->prepare("UPDATE bookings SET payment_status = ?, amount_paid = ? WHERE id = ?");
            if ($stmt->execute([$payment_status, $amount_paid, $booking_id])) {
                echo json_encode(['status' => 'success']);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Gagal memperbarui pembayaran']);
            }
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Data pembayaran tidak valid']);
        }
        exit;
    }

    // ADD MANUAL BOOKING (Admin creates booking for WA/walk-in customers)
    if ($_GET['action'] === 'add_manual_booking') {
        $customer_name = trim($_POST['customer_name'] ?? '');
        $customer_username = trim($_POST['customer_username'] ?? '');
        $package_id = intval($_POST['package_id'] ?? 0);
        $booking_date = trim($_POST['booking_date'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $payment_status = $_POST['payment_status'] ?? 'Belum Bayar';
        $amount_paid = intval($_POST['amount_paid'] ?? 0);

        if (empty($customer_username) || $package_id <= 0 || empty($booking_date)) {
            echo json_encode(['status' => 'error', 'message' => 'Username/No WA, paket, dan tanggal wajib diisi!']);
            exit;
        }

        if (!in_array($payment_status, ['Belum Bayar', 'DP Terverifikasi', 'Lunas Terverifikasi'])) {
            echo json_encode(['status' => 'error', 'message' => 'Status pembayaran tidak valid']);
            exit;
        }

        // Find or create customer account
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->execute([$customer_username]);
        $existing_user = $stmt->fetch();

        if ($existing_user) {
            $customer_id = $existing_user['id'];
        } else {
            // Auto-create customer account with default password
            $default_password = password_hash('qais123', PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, 'customer')");
            if ($stmt->execute([$customer_username, $default_password])) {
                $customer_id = $pdo->lastInsertId();
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Gagal membuat akun pelanggan baru']);
                exit;
            }
        }

        // Determine booking status based on payment
        $booking_status = 'Menunggu';
        if ($payment_status === 'DP Terverifikasi') {
            $booking_status = 'Sedang Diproses';
        } elseif ($payment_status === 'Lunas Terverifikasi') {
            $booking_status = 'Sedang Diproses';
        }

        // Insert booking
        $stmt = $pdo->prepare("INSERT INTO bookings (customer_id, package_id, booking_date, address, status, payment_status, amount_paid) VALUES (?, ?, ?, ?, ?, ?, ?)");
        if ($stmt->execute([$customer_id, $package_id, $booking_date, $address, $booking_status, $payment_status, $amount_paid])) {
            echo json_encode(['status' => 'success', 'message' => 'Pesanan manual berhasil ditambahkan!']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Gagal menyimpan data booking']);
        }
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - Qais Photo Studio</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        :root {
            --sidebar-width: 300px;
            --admin-bg: #f8fafc;
        }
        body {
            background-color: var(--admin-bg);
            height: 100vh;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }
        
        /* Header styling matching Steel Blue scheme */
        .admin-navbar {
            background-color: var(--white);
            border-bottom: 1px solid rgba(87, 121, 147, 0.15);
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: var(--shadow-sm);
            z-index: 10;
        }
        .admin-logo {
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--teal-dark);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .admin-logo img {
            height: 38px;
            border-radius: 8px;
        }
        .admin-nav-tabs {
            display: flex;
            gap: 0.5rem;
        }
        .tab-btn {
            padding: 0.6rem 1.2rem;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.9rem;
            cursor: pointer;
            transition: var(--transition);
            border: none;
            background: transparent;
            color: var(--text-light);
        }
        .tab-btn:hover {
            background-color: var(--teal-light);
            color: var(--teal-primary);
        }
        .tab-btn.active {
            background-color: var(--teal-primary);
            color: var(--white);
        }
        .admin-user {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        /* Layout views */
        .view-section {
            display: none;
            height: calc(100vh - 72px);
            width: 100%;
        }
        .view-section.active {
            display: flex;
        }
        
        /* 1. CHAT VIEW LAYOUT */
        .chat-container {
            width: 100%;
            display: flex;
            height: 100%;
        }
        .chat-sidebar {
            width: var(--sidebar-width);
            background-color: var(--white);
            border-right: 1px solid #e2e8f0;
            display: flex;
            flex-direction: column;
        }
        .sidebar-header {
            padding: 1.5rem;
            border-bottom: 1px solid #f1f5f9;
        }
        .sidebar-header h2 {
            font-size: 1.15rem;
            text-align: left;
            margin: 0;
            color: var(--text-main);
            font-weight: 700;
        }
        .stats-summary {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin-top: 12px;
        }
        .stat-card {
            background-color: var(--teal-light);
            padding: 10px;
            border-radius: 12px;
            text-align: center;
            font-size: 0.8rem;
            border: 1px solid rgba(87, 121, 147, 0.1);
        }
        .stat-card strong {
            display: block;
            font-size: 1.2rem;
            color: var(--teal-primary);
        }
        .customer-list {
            flex: 1;
            overflow-y: auto;
        }
        .customer-item {
            padding: 1.25rem 1.5rem;
            border-bottom: 1px solid #f8fafc;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }
        .customer-item:hover {
            background-color: var(--teal-light);
        }
        .customer-item.active {
            background-color: var(--teal-light);
            border-left: 4px solid var(--teal-primary);
        }
        .customer-info {
            flex: 1;
            min-width: 0;
        }
        .customer-name {
            font-weight: 600;
            font-size: 0.95rem;
            color: var(--text-main);
            margin-bottom: 3px;
        }
        .customer-last-msg {
            font-size: 0.8rem;
            color: var(--text-light);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .badge-unread {
            background-color: #ef4444;
            color: var(--white);
            font-size: 0.7rem;
            font-weight: bold;
            padding: 3px 7px;
            border-radius: 50%;
        }
        
        .chat-pane {
            flex: 1;
            display: flex;
            flex-direction: column;
            background-color: #f1f5f9;
        }
        .no-chat {
            margin: auto;
            text-align: center;
            color: var(--text-light);
        }
        .no-chat-icon {
            font-size: 4rem;
            margin-bottom: 1rem;
        }
        
        .chat-header {
            background-color: var(--white);
            padding: 1.25rem 2rem;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .chat-header h3 {
            font-size: 1.1rem;
            margin: 0;
            color: var(--text-main);
        }
        
        .chat-body {
            flex: 1;
            padding: 2rem;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 1rem;
            background-color: #f8fafc;
        }
        
        .chat-footer {
            background-color: var(--white);
            padding: 1.25rem 2rem;
            border-top: 1px solid #e2e8f0;
        }
        .chat-footer form {
            display: flex;
            gap: 1rem;
        }
        .chat-footer input {
            flex: 1;
            padding: 0.85rem 1.2rem;
            border: 1.5px solid #e2e8f0;
            border-radius: 12px;
            outline: none;
            font-size: 0.95rem;
            transition: var(--transition);
        }
        .chat-footer input:focus {
            border-color: var(--teal-primary);
            box-shadow: 0 0 0 3px rgba(87, 121, 147, 0.15);
        }
        
        /* 2. BOOKINGS VIEW LAYOUT */
        .bookings-container {
            flex: 1;
            padding: 2rem;
            overflow-y: auto;
            width: 100%;
        }
        .bookings-card {
            background: var(--white);
            border-radius: var(--radius);
            box-shadow: var(--shadow-sm);
            border: 1px solid rgba(87, 121, 147, 0.1);
            padding: 2rem;
            margin-bottom: 2rem;
        }
        .bookings-card h2 {
            font-size: 1.5rem;
            text-align: left;
            margin-bottom: 1.5rem;
            color: var(--text-main);
        }
        .table-responsive {
            width: 100%;
            overflow-x: auto;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
            font-size: 0.95rem;
        }
        th, td {
            padding: 1rem;
            border-bottom: 1px solid #e2e8f0;
        }
        th {
            background-color: var(--teal-light);
            color: var(--teal-dark);
            font-weight: 600;
        }
        tr:hover {
            background-color: #f8fafc;
        }
        
        /* Status Badges */
        .badge-status {
            padding: 0.4rem 0.8rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            display: inline-block;
        }
        .badge-status.menunggu {
            background-color: #fef3c7;
            color: #d97706;
        }
        .badge-status.proses {
            background-color: #dbeafe;
            color: #2563eb;
        }
        .badge-status.selesai {
            background-color: #d1fae5;
            color: #059669;
        }
        .badge-status.batal {
            background-color: #fee2e2;
            color: #dc2626;
        }
        
        /* Select status dropdown style */
        .status-select {
            padding: 0.35rem 0.75rem;
            border-radius: 8px;
            border: 1px solid #cbd5e1;
            background-color: var(--white);
            font-size: 0.85rem;
            font-weight: 500;
            outline: none;
            cursor: pointer;
            transition: var(--transition);
        }
        .status-select:focus {
            border-color: var(--teal-primary);
        }

        /* Package styling */
        .package-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 1.5rem;
            margin-top: 1rem;
        }
        .package-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);
            border: 1px solid rgba(87,121,147,0.15);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .package-card h3 {
            margin: 0 0 10px 0;
            color: var(--teal-dark);
            font-size: 1.2rem;
        }
        .package-price {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--teal-primary);
            margin-bottom: 10px;
        }
        .package-desc {
            font-size: 0.85rem;
            color: var(--text-light);
            margin-bottom: 15px;
            min-height: 40px;
        }
        .package-features {
            font-size: 0.8rem;
            padding-left: 1.25rem;
            margin-bottom: 20px;
        }
        .package-features li {
            margin-bottom: 5px;
        }
        .package-actions {
            display: flex;
            gap: 10px;
        }
    </style>
</head>
<body>

    <!-- Header Panel Admin -->
    <header class="admin-navbar">
        <div class="admin-logo">
            <img src="assets/logo.jpg" alt="Qais Logo">
            <span>QAIS STUDIO — Admin Panel</span>
        </div>
        
        <div class="admin-nav-tabs">
            <button class="tab-btn active" id="btnChatView" onclick="switchView('chat')">💬 Pesan Pelanggan</button>
            <button class="tab-btn" id="btnBookingsView" onclick="switchView('bookings')">📅 Status Pemesanan</button>
            <button class="tab-btn" id="btnPackagesView" onclick="switchView('packages')">📦 Kelola Paket</button>
        </div>

        <div class="admin-user">
            <span>Halo, <strong><?php echo htmlspecialchars($admin_username); ?></strong></span>
            <a href="index.php?action=logout" class="btn btn-outline" style="padding: 0.4rem 1.2rem; font-size: 0.85rem; border-radius: 8px;">Logout</a>
        </div>
    </header>

    <!-- 1. LIVE CHAT PANEL VIEW -->
    <section id="chatViewSection" class="view-section active">
        <div class="chat-container">
            <!-- Sidebar -->
            <aside class="chat-sidebar">
                <div class="sidebar-header">
                    <h2>Pelanggan</h2>
                    
                    <!-- Sub-tabs for pre-sales vs post-bookings -->
                    <div style="display: flex; gap: 5px; margin-top: 12px; background: #eef3f7; padding: 4px; border-radius: 8px; border: 1px solid #cbd5e1;">
                        <button class="tab-btn active" id="btnSubTabTanya" onclick="switchSidebarTab('tanya')" style="flex:1; padding: 0.4rem; font-size: 0.75rem; border-radius: 6px; font-weight:600; text-align:center; box-shadow: none;">Tanya-Tanya</button>
                        <button class="tab-btn" id="btnSubTabBooking" onclick="switchSidebarTab('booking')" style="flex:1; padding: 0.4rem; font-size: 0.75rem; border-radius: 6px; font-weight:600; text-align:center; box-shadow: none;">Sudah Booking</button>
                    </div>

                    <div class="stats-summary">
                        <div class="stat-card">
                            <strong id="statUsers">0</strong> Chat Aktif
                        </div>
                        <div class="stat-card">
                            <strong id="statMsgs">0</strong> Pesan
                        </div>
                    </div>
                </div>
                
                <div class="customer-list" id="customerList">
                    <div style="padding: 2rem; text-align: center; color: var(--text-light); font-size: 0.85rem;">Memuat daftar pelanggan...</div>
                </div>
            </aside>

            <!-- Chat pane content -->
            <main class="chat-pane" id="chatPane">
                <div class="no-chat">
                    <div class="no-chat-icon">💬</div>
                    <h3>Pilih Percakapan</h3>
                    <p>Pilih salah satu pelanggan di panel kiri untuk membuka obrolan.</p>
                </div>
            </main>
        </div>
    </section>

    <!-- 2. BOOKINGS PANEL VIEW -->
    <section id="bookingsViewSection" class="view-section">
        <div class="bookings-container">
            <div class="bookings-card">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 15px;">
                    <h2 style="margin: 0;">Daftar Booking & Status Pemesanan Pelanggan</h2>
                    <div style="display: flex; gap: 10px; align-items: center;">
                        <input type="text" id="bookingSearchInput" oninput="filterBookingsTable()" placeholder="Cari nama, ID booking, status, atau paket..." style="padding: 0.6rem 1.2rem; border-radius: 8px; border: 1.5px solid #cbd5e1; width: 300px; outline: none; font-size: 0.85rem;">
                        <button onclick="openAddBookingModal()" class="btn btn-primary" style="padding: 0.6rem 1.2rem; border-radius: 8px; font-size: 0.85rem; white-space: nowrap;">➕ Tambah Pesanan Manual</button>
                        <button onclick="exportToExcel()" class="btn btn-primary" style="background-color: #16a34a; border-color: #16a34a; padding: 0.6rem 1.2rem; border-radius: 8px; font-size: 0.85rem; color: white;">📥 Export Excel</button>
                    </div>
                </div>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nama Pelanggan</th>
                                <th>Paket Layanan</th>
                                <th>Tanggal Booking</th>
                                <th>Alamat</th>
                                <th>Status Proses</th>
                                <th>Ubah Status</th>
                                <th>Bukti Transfer</th>
                                <th>Status Pembayaran</th>
                                <th>Jumlah Bayar (Rp)</th>
                                <th>Simpan Pembayaran</th>
                                <th>Cetak</th>
                            </tr>
                        </thead>
                        <tbody id="bookingsTableBody">
                            <tr>
                                <td colspan="13" style="text-align: center; color: var(--text-light);">Memuat data booking...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>

    <!-- 3. PACKAGES PANEL VIEW -->
    <section id="packagesViewSection" class="view-section">
        <div class="bookings-container">
            <div class="bookings-card">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
                    <h2 style="margin: 0;">Kelola Paket Layanan Foto</h2>
                    <button class="btn btn-primary" onclick="openPackageModal(0, '', 0, '', '', 0)">➕ Tambah Paket Baru</button>
                </div>
                <div class="package-grid" id="packageListGrid">
                    <p style="text-align: center; color: var(--text-light); width: 100%;">Memuat data paket...</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Package Modal Form -->
    <div id="packageModal" class="modal">
        <div class="modal-content" style="background: white; padding: 2rem; border-radius: 12px; max-width: 500px; width: 90%; margin: auto; position: relative;">
            <span class="close-btn" onclick="closePackageModal()" style="position: absolute; right: 20px; top: 20px; font-size: 1.5rem; cursor: pointer;">&times;</span>
            <h2 id="packageModalTitle" style="margin-bottom: 1.5rem; color: var(--teal-dark);">Tambah Paket</h2>
            <form id="packageForm" onsubmit="savePackage(event)">
                <input type="hidden" id="packageId" name="id">
                <div class="form-group" style="margin-bottom: 1rem;">
                    <label style="display: block; font-weight: 600; margin-bottom: 5px;">Nama Paket</label>
                    <input type="text" id="packageName" name="name" required style="width: 100%; padding: 0.75rem; border: 1.5px solid #e2e8f0; border-radius: 8px;">
                </div>
                <div class="form-group" style="margin-bottom: 1rem;">
                    <label style="display: block; font-weight: 600; margin-bottom: 5px;">Harga (Rp)</label>
                    <input type="number" id="packagePrice" name="price" required style="width: 100%; padding: 0.75rem; border: 1.5px solid #e2e8f0; border-radius: 8px;">
                </div>
                <div class="form-group" style="margin-bottom: 1rem;">
                    <label style="display: block; font-weight: 600; margin-bottom: 5px;">Deskripsi</label>
                    <textarea id="packageDescription" name="description" required style="width: 100%; padding: 0.75rem; border: 1.5px solid #e2e8f0; border-radius: 8px; min-height: 80px;"></textarea>
                </div>
                <div class="form-group" style="margin-bottom: 1rem;">
                    <label style="display: block; font-weight: 600; margin-bottom: 5px;">Fitur (Pisahkan dengan koma)</label>
                    <textarea id="packageFeaturesInput" name="features" required placeholder="Contoh: Foto Edit Premium, Sesi Foto 2 Jam" style="width: 100%; padding: 0.75rem; border: 1.5px solid #e2e8f0; border-radius: 8px; min-height: 80px;"></textarea>
                </div>
                <div class="form-group" style="margin-bottom: 1.5rem; display: flex; align-items: center; gap: 10px;">
                    <input type="checkbox" id="packageBestSeller" name="is_best_seller" value="1">
                    <label for="packageBestSeller" style="font-weight: 600;">Jadikan Best Seller</label>
                </div>
                <button type="submit" class="btn btn-primary" style="width: 100%; padding: 0.75rem;">Simpan Paket</button>
            </form>
        </div>
    </div>

    <!-- Add Manual Booking Modal -->
    <div id="addBookingModal" class="modal">
        <div class="modal-content" style="background: white; padding: 2rem; border-radius: 12px; max-width: 550px; width: 90%; margin: auto; position: relative;">
            <span class="close-btn" onclick="closeAddBookingModal()" style="position: absolute; right: 20px; top: 20px; font-size: 1.5rem; cursor: pointer;">&times;</span>
            <h2 style="margin-bottom: 0.5rem; color: var(--teal-dark);">Tambah Pesanan Manual</h2>
            <p style="margin-bottom: 1.5rem; font-size: 0.85rem; color: var(--text-light);">Catat pesanan pelanggan dari WhatsApp atau datang langsung.</p>
            <form id="addBookingForm" onsubmit="submitManualBooking(event)">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem;">
                    <div class="form-group">
                        <label style="display: block; font-weight: 600; margin-bottom: 5px;">Nama Pelanggan</label>
                        <input type="text" id="manualCustName" placeholder="Nama lengkap" required style="width: 100%; padding: 0.75rem; border: 1.5px solid #e2e8f0; border-radius: 8px;">
                    </div>
                    <div class="form-group">
                        <label style="display: block; font-weight: 600; margin-bottom: 5px;">No. WA / Username</label>
                        <input type="text" id="manualCustUsername" placeholder="Contoh: 08151234xxxx" required style="width: 100%; padding: 0.75rem; border: 1.5px solid #e2e8f0; border-radius: 8px;">
                    </div>
                </div>
                <div class="form-group" style="margin-bottom: 1rem;">
                    <label style="display: block; font-weight: 600; margin-bottom: 5px;">Pilih Paket Layanan</label>
                    <select id="manualPackageId" required style="width: 100%; padding: 0.75rem; border: 1.5px solid #e2e8f0; border-radius: 8px; background: white;">
                        <option value="">-- Pilih Paket --</option>
                    </select>
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem;">
                    <div class="form-group">
                        <label style="display: block; font-weight: 600; margin-bottom: 5px;">Tanggal Booking</label>
                        <input type="date" id="manualBookingDate" required style="width: 100%; padding: 0.75rem; border: 1.5px solid #e2e8f0; border-radius: 8px;">
                    </div>
                    <div class="form-group">
                        <label style="display: block; font-weight: 600; margin-bottom: 5px;">Status Pembayaran</label>
                        <select id="manualPayStatus" style="width: 100%; padding: 0.75rem; border: 1.5px solid #e2e8f0; border-radius: 8px; background: white;">
                            <option value="Belum Bayar">Belum Bayar</option>
                            <option value="DP Terverifikasi">DP Terverifikasi</option>
                            <option value="Lunas Terverifikasi">Lunas Terverifikasi</option>
                        </select>
                    </div>
                </div>
                <div class="form-group" style="margin-bottom: 1rem;">
                    <label style="display: block; font-weight: 600; margin-bottom: 5px;">Alamat Lengkap</label>
                    <input type="text" id="manualAddress" placeholder="Contoh: Jl. Mawar No. 12, Bekasi Barat" style="width: 100%; padding: 0.75rem; border: 1.5px solid #e2e8f0; border-radius: 8px;">
                </div>
                <div class="form-group" style="margin-bottom: 1.5rem;">
                    <label style="display: block; font-weight: 600; margin-bottom: 5px;">Jumlah Bayar (Rp)</label>
                    <input type="number" id="manualAmountPaid" value="0" min="0" style="width: 100%; padding: 0.75rem; border: 1.5px solid #e2e8f0; border-radius: 8px;">
                </div>
                <button type="submit" class="btn btn-primary" style="width: 100%; padding: 0.75rem;">Simpan Pesanan Manual</button>
            </form>
        </div>
    </div>

    <script>
        let selectedCustomerId = null;
        let selectedCustomerName = '';
        let chatInterval = null;
        let sidebarInterval = null;
        let lastMsgCount = 0;

        // Switch Tabs view
        function switchView(viewName) {
            document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
            document.querySelectorAll('.view-section').forEach(sec => sec.classList.remove('active'));
            
            if (viewName === 'chat') {
                document.getElementById('btnChatView').classList.add('active');
                document.getElementById('chatViewSection').classList.add('active');
            } else if (viewName === 'bookings') {
                document.getElementById('btnBookingsView').classList.add('active');
                document.getElementById('bookingsViewSection').classList.add('active');
                loadBookings();
            } else if (viewName === 'packages') {
                document.getElementById('btnPackagesView').classList.add('active');
                document.getElementById('packagesViewSection').classList.add('active');
                loadPackages();
            }
        }

        // Fetch Stats
        async function fetchStats() {
            try {
                const res = await fetch('admin_dashboard.php?action=get_stats');
                const data = await res.json();
                if (data.status === 'success') {
                    document.getElementById('statUsers').innerText = data.users;
                    document.getElementById('statMsgs').innerText = data.messages;
                }
            } catch (e) {
                console.error(e);
            }
        }

        let currentSidebarTab = 'tanya';

        function switchSidebarTab(tabName) {
            currentSidebarTab = tabName;
            document.getElementById('btnSubTabTanya').classList.remove('active');
            document.getElementById('btnSubTabBooking').classList.remove('active');
            
            if (tabName === 'tanya') {
                document.getElementById('btnSubTabTanya').classList.add('active');
            } else {
                document.getElementById('btnSubTabBooking').classList.add('active');
            }
            loadCustomers();
        }

        // Load active customer list in sidebar
        async function loadCustomers() {
            try {
                const res = await fetch('admin_dashboard.php?action=get_customers');
                const data = await res.json();
                if (data.status === 'success') {
                    const list = document.getElementById('customerList');
                    let html = '';
                    
                    if (data.customers.length === 0) {
                        list.innerHTML = `<div style="padding: 2rem; text-align: center; color: var(--text-light); font-size: 0.85rem;">Belum ada riwayat chat.</div>`;
                        return;
                    }

                    const filtered = data.customers.filter(c => {
                        if (currentSidebarTab === 'tanya') {
                            return parseInt(c.booking_count) === 0;
                        } else {
                            return parseInt(c.booking_count) > 0;
                        }
                    });

                    if (filtered.length === 0) {
                        list.innerHTML = `<div style="padding: 2rem; text-align: center; color: var(--text-light); font-size: 0.85rem;">Tidak ada chat di kategori ini.</div>`;
                        return;
                    }

                    filtered.forEach(c => {
                        const isActive = c.id == selectedCustomerId ? 'active' : '';
                        const lastMsg = c.last_msg ? escapeHTML(c.last_msg) : '<i>Belum ada pesan</i>';
                        const badge = c.unread_count > 0 ? `<span class="badge-unread">${c.unread_count}</span>` : '';
                        
                        html += `
                            <div class="customer-item ${isActive}" onclick="selectCustomer(${c.id}, '${c.username}')">
                                <div class="customer-info">
                                    <div class="customer-name">${escapeHTML(c.username)}</div>
                                    <div class="customer-last-msg">${lastMsg}</div>
                                </div>
                                ${badge}
                            </div>
                        `;
                    });
                    list.innerHTML = html;
                }
            } catch (e) {
                console.error(e);
            }
        }

        // Select Customer to chat
        function selectCustomer(id, name) {
            selectedCustomerId = id;
            selectedCustomerName = name;
            lastMsgCount = 0;
            
            const pane = document.getElementById('chatPane');
            pane.innerHTML = `
                <div class="chat-header">
                    <h3>Percakapan dengan ${escapeHTML(name)}</h3>
                </div>
                <div class="chat-body" id="paneBody">
                    <div style="padding: 2rem; text-align: center; color: var(--text-light);">Memuat pesan...</div>
                </div>
                <div class="chat-footer">
                    <form id="replyForm" onsubmit="sendReply(event)">
                        <input type="text" id="replyInput" placeholder="Tulis balasan Anda ke ${escapeHTML(name)}..." autocomplete="off" required>
                        <button type="submit" class="btn btn-primary" style="padding: 0.75rem 2.2rem; border-radius: 12px;">Kirim</button>
                    </form>
                </div>
            `;
            
            loadCustomers();
            clearInterval(chatInterval);
            pollMessages();
            chatInterval = setInterval(pollMessages, 2500);
        }

        // Poll messages for active chat
        async function pollMessages() {
            if (!selectedCustomerId) return;
            try {
                const res = await fetch(`api_chat.php?action=fetch&partner_id=${selectedCustomerId}`);
                const data = await res.json();
                
                if (data.status === 'success') {
                    const messages = data.messages;
                    const body = document.getElementById('paneBody');
                    if (!body) return;

                    let html = '';
                    if (messages.length === 0) {
                        body.innerHTML = `<div style="padding: 2rem; text-align: center; color: var(--text-light);">Belum ada obrolan.</div>`;
                        return;
                    }

                    messages.forEach(msg => {
                        const isAdmin = parseInt(msg.sender_id) === <?php echo $admin_id; ?>;
                        const time = new Date(msg.created_at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
                        
                        html += `
                            <div class="message ${isAdmin ? 'sent' : 'received'}">
                                <div class="message-text">${escapeHTML(msg.message)}</div>
                                <div class="message-time">${time}</div>
                            </div>
                        `;
                    });
                    body.innerHTML = html;

                    if (messages.length > lastMsgCount) {
                        body.scrollTop = body.scrollHeight;
                        lastMsgCount = messages.length;
                    }
                }
            } catch (e) {
                console.error(e);
            }
        }

        // Send reply message
        async function sendReply(e) {
            e.preventDefault();
            const input = document.getElementById('replyInput');
            const msg = input.value.trim();
            if (!msg || !selectedCustomerId) return;

            try {
                const formData = new FormData();
                formData.append('message', msg);
                formData.append('receiver_id', selectedCustomerId);
                input.value = '';

                const res = await fetch('api_chat.php?action=send', {
                    method: 'POST',
                    body: formData
                });
                const data = await res.json();
                if (data.status === 'success') {
                    pollMessages();
                    loadCustomers();
                }
            } catch (e) {
                console.error(e);
            }
        }

        // Load Bookings Data Table
        let bookingsData = [];

        async function loadBookings() {
            try {
                const res = await fetch('admin_dashboard.php?action=get_bookings');
                const data = await res.json();
                
                if (data.status === 'success') {
                    bookingsData = data.bookings;
                    filterBookingsTable(); // Apply current search query filter and render
                }
            } catch (e) {
                console.error('Error loading bookings:', e);
            }
        }

        // Filter bookings table client-side
        function filterBookingsTable() {
            const query = (document.getElementById('bookingSearchInput')?.value || '').toLowerCase().trim();
            const tbody = document.getElementById('bookingsTableBody');
            if (!tbody) return;

            const filtered = bookingsData.filter(b => {
                return (
                    (`#BOOK-${b.id}`).toLowerCase().includes(query) ||
                    (b.username || '').toLowerCase().includes(query) ||
                    (b.package_name || '').toLowerCase().includes(query) ||
                    (b.booking_date || '').toLowerCase().includes(query) ||
                    (b.address || '').toLowerCase().includes(query) ||
                    (b.status || '').toLowerCase().includes(query) ||
                    (b.payment_status || '').toLowerCase().includes(query)
                );
            });

            if (filtered.length === 0) {
                tbody.innerHTML = `<tr><td colspan="13" style="text-align: center; color: var(--text-light); padding: 2rem;">Tidak ada pemesanan yang cocok dengan pencarian Anda.</td></tr>`;
                return;
            }

            let html = '';
            filtered.forEach(b => {
                let statusClass = 'menunggu';
                if (b.status === 'Sedang Diproses') statusClass = 'proses';
                else if (b.status === 'Selesai') statusClass = 'selesai';
                else if (b.status === 'Batal') statusClass = 'batal';

                let payStatusClass = 'batal';
                if (b.payment_status === 'DP Terverifikasi') payStatusClass = 'proses';
                else if (b.payment_status === 'Lunas Terverifikasi') payStatusClass = 'selesai';

                // Receipt proof image check
                let proofHtml = '<i>Belum ada</i>';
                if (b.payment_proof) {
                    proofHtml = `<a href="${escapeHTML(b.payment_proof)}" target="_blank" style="color: var(--teal-primary); font-weight:600; text-decoration:underline;">Lihat Bukti</a>`;
                }

                // Receipt Print link check
                let receiptHtml = '-';
                if (b.payment_status !== 'Belum Bayar') {
                    receiptHtml = `<a href="receipt.php?id=${b.id}" target="_blank" class="btn btn-outline" style="padding: 0.35rem 0.65rem; font-size: 0.75rem; border-radius: 6px;">Cetak</a>`;
                }

                html += `
                    <tr>
                        <td>#BOOK-${b.id}</td>
                        <td><strong>${escapeHTML(b.username)}</strong></td>
                        <td>${escapeHTML(b.package_name)}</td>
                        <td>${b.booking_date}</td>
                        <td style="font-size: 0.85rem;">${escapeHTML(b.address || '-')}</td>
                        <td>
                            <span class="badge-status ${statusClass}">${b.status}</span>
                        </td>
                        <td>
                            <select class="status-select" onchange="updateBookingStatus(${b.id}, this.value)">
                                <option value="Menunggu" ${b.status === 'Menunggu' ? 'selected' : ''}>Menunggu</option>
                                <option value="Sedang Diproses" ${b.status === 'Sedang Diproses' ? 'selected' : ''}>Sedang Diproses</option>
                                <option value="Selesai" ${b.status === 'Selesai' ? 'selected' : ''}>Selesai</option>
                                <option value="Batal" ${b.status === 'Batal' ? 'selected' : ''}>Batal</option>
                            </select>
                        </td>
                        <td>${proofHtml}</td>
                        <td>
                            <select class="status-select" id="payStatus-${b.id}">
                                <option value="Belum Bayar" ${b.payment_status === 'Belum Bayar' ? 'selected' : ''}>Belum Bayar</option>
                                <option value="DP Terverifikasi" ${b.payment_status === 'DP Terverifikasi' ? 'selected' : ''}>DP Terverifikasi</option>
                                <option value="Lunas Terverifikasi" ${b.payment_status === 'Lunas Terverifikasi' ? 'selected' : ''}>Lunas Terverifikasi</option>
                            </select>
                        </td>
                        <td>
                            <input type="number" id="payAmount-${b.id}" value="${b.amount_paid || 0}" style="width: 100px; padding: 0.3rem; border: 1px solid #cbd5e1; border-radius: 6px;">
                        </td>
                        <td>
                            <button class="btn btn-primary" onclick="updateBookingPayment(${b.id})" style="padding: 0.35rem 0.75rem; font-size: 0.75rem; border-radius: 6px;">Simpan</button>
                        </td>
                        <td>${receiptHtml}</td>
                    </tr>
                `;
            });
            tbody.innerHTML = html;
        }

        // Export bookings list to Excel (CSV format)
        function exportToExcel() {
            if (bookingsData.length === 0) {
                alert('Tidak ada data booking untuk diexport.');
                return;
            }

            let csv = [];
            // Columns headers
            csv.push(['ID Booking', 'Nama Pelanggan', 'Paket Layanan', 'Tanggal Booking', 'Alamat', 'Status Proses', 'Status Pembayaran', 'Jumlah Bayar (Rp)'].join(','));
            
            bookingsData.forEach(b => {
                let row = [
                    `#BOOK-${b.id}`,
                    `"${(b.username || '').replace(/"/g, '""')}"`,
                    `"${(b.package_name || '').replace(/"/g, '""')}"`,
                    b.booking_date,
                    `"${(b.address || '-').replace(/"/g, '""')}"`,
                    b.status,
                    b.payment_status,
                    b.amount_paid
                ];
                csv.push(row.join(','));
            });
            
            // Generate and trigger download
            const csvContent = "data:text/csv;charset=utf-8,\uFEFF" + csv.join("\n");
            const encodedUri = encodeURI(csvContent);
            const link = document.createElement("a");
            link.setAttribute("href", encodedUri);
            link.setAttribute("download", "daftar_booking_qais_studio.csv");
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }

        // Update Booking Status via AJAX
        async function updateBookingStatus(id, newStatus) {
            try {
                const formData = new FormData();
                formData.append('booking_id', id);
                formData.append('status', newStatus);

                const res = await fetch('admin_dashboard.php?action=update_booking_status', {
                    method: 'POST',
                    body: formData
                });
                const data = await res.json();
                
                if (data.status === 'success') {
                    loadBookings(); 
                    fetchStats();   
                } else {
                    alert('Gagal memperbarui status: ' + data.message);
                }
            } catch (e) {
                console.error('Error updating status:', e);
            }
        }

        // Update Booking Payment Status and Amount Paid via AJAX
        async function updateBookingPayment(id) {
            const statusSelect = document.getElementById(`payStatus-${id}`);
            const amountInput = document.getElementById(`payAmount-${id}`);
            if (!statusSelect || !amountInput) return;

            try {
                const formData = new FormData();
                formData.append('booking_id', id);
                formData.append('payment_status', statusSelect.value);
                formData.append('amount_paid', amountInput.value);

                const res = await fetch('admin_dashboard.php?action=update_booking_payment', {
                    method: 'POST',
                    body: formData
                });
                const data = await res.json();
                
                if (data.status === 'success') {
                    alert('Data pembayaran berhasil diperbarui!');
                    loadBookings(); 
                } else {
                    alert('Gagal memperbarui pembayaran: ' + data.message);
                }
            } catch (e) {
                console.error('Error updating payment:', e);
            }
        }

        // Load Packages Data Table
        let packagesData = [];

        async function loadPackages() {
            try {
                const res = await fetch('admin_dashboard.php?action=get_packages');
                const data = await res.json();
                if (data.status === 'success') {
                    packagesData = data.packages;
                    const grid = document.getElementById('packageListGrid');
                    let html = '';
                    if (data.packages.length === 0) {
                        grid.innerHTML = '<p style="text-align: center; color: var(--text-light); width: 100%;">Belum ada paket terdaftar.</p>';
                        return;
                    }
                    data.packages.forEach(pkg => {
                        const featuresList = pkg.features.split(',').map(f => `<li>${escapeHTML(f.trim())}</li>`).join('');
                        const isBestSellerBadge = pkg.is_best_seller == 1 ? '<span style="background: var(--teal-primary); color: white; padding: 2px 8px; border-radius: 10px; font-size: 0.7rem; font-weight:bold; margin-left: 10px;">BEST SELLER</span>' : '';
                        
                        html += `
                            <div class="package-card">
                                <div>
                                    <h3>${escapeHTML(pkg.name)} ${isBestSellerBadge}</h3>
                                    <div class="package-price">Rp ${new Intl.NumberFormat('id-ID').format(pkg.price)}</div>
                                    <div class="package-desc">${escapeHTML(pkg.description)}</div>
                                    <ul class="package-features">
                                        ${featuresList}
                                    </ul>
                                </div>
                                <div class="package-actions">
                                    <button class="btn btn-outline" onclick="editPackage(${pkg.id})" style="padding: 0.5rem; flex: 1; font-size: 0.8rem;">✏️ Edit</button>
                                    <button class="btn btn-primary" onclick="deletePackage(${pkg.id})" style="background: #ef4444; border-color: #ef4444; padding: 0.5rem; flex: 1; font-size: 0.8rem;">🗑️ Hapus</button>
                                </div>
                            </div>
                        `;
                    });
                    grid.innerHTML = html;
                }
            } catch (e) {
                console.error('Error loading packages:', e);
            }
        }

        // Edit Package Helper
        function editPackage(id) {
            const pkg = packagesData.find(p => p.id === id);
            if (pkg) {
                openPackageModal(pkg.id, pkg.name, pkg.price, pkg.description, pkg.features, pkg.is_best_seller);
            }
        }

        // Open Package Modal Form
        function openPackageModal(id, name, price, description, features, is_best_seller) {
            document.getElementById('packageId').value = id;
            document.getElementById('packageName').value = name;
            document.getElementById('packagePrice').value = price;
            document.getElementById('packageDescription').value = description;
            document.getElementById('packageFeaturesInput').value = features;
            document.getElementById('packageBestSeller').checked = is_best_seller == 1;

            if (id > 0) {
                document.getElementById('packageModalTitle').innerText = 'Edit Paket Layanan';
            } else {
                document.getElementById('packageModalTitle').innerText = 'Tambah Paket Layanan';
            }

            document.getElementById('packageModal').classList.add('show');
        }

        // Close Package Modal Form
        function closePackageModal() {
            document.getElementById('packageModal').classList.remove('show');
        }

        // Save Package via AJAX
        async function savePackage(e) {
            e.preventDefault();
            const id = document.getElementById('packageId').value;
            const name = document.getElementById('packageName').value;
            const price = document.getElementById('packagePrice').value;
            const description = document.getElementById('packageDescription').value;
            const features = document.getElementById('packageFeaturesInput').value;
            const is_best_seller = document.getElementById('packageBestSeller').checked ? 1 : 0;

            try {
                const formData = new FormData();
                formData.append('id', id);
                formData.append('name', name);
                formData.append('price', price);
                formData.append('description', description);
                formData.append('features', features);
                formData.append('is_best_seller', is_best_seller);

                const res = await fetch('admin_dashboard.php?action=save_package', {
                    method: 'POST',
                    body: formData
                });
                const data = await res.json();
                if (data.status === 'success') {
                    alert('Paket berhasil disimpan!');
                    closePackageModal();
                    loadPackages();
                } else {
                    alert('Gagal menyimpan paket: ' + data.message);
                }
            } catch (e) {
                console.error('Error saving package:', e);
            }
        }

        // Delete Package via AJAX
        async function deletePackage(id) {
            if (!confirm('Apakah Anda yakin ingin menghapus paket ini?')) return;
            try {
                const res = await fetch(`admin_dashboard.php?action=delete_package&id=${id}`);
                const data = await res.json();
                if (data.status === 'success') {
                    alert('Paket berhasil dihapus!');
                    loadPackages();
                } else {
                    alert('Gagal menghapus paket: ' + data.message);
                }
            } catch (e) {
                console.error('Error deleting package:', e);
            }
        }

        // ===== MANUAL BOOKING FUNCTIONS =====

        // Open Manual Booking Modal
        async function openAddBookingModal() {
            // Load packages into dropdown
            const select = document.getElementById('manualPackageId');
            select.innerHTML = '<option value="">-- Pilih Paket --</option>';
            
            try {
                const res = await fetch('admin_dashboard.php?action=get_packages');
                const data = await res.json();
                if (data.status === 'success') {
                    data.packages.forEach(pkg => {
                        const opt = document.createElement('option');
                        opt.value = pkg.id;
                        opt.textContent = `${pkg.name} — Rp ${new Intl.NumberFormat('id-ID').format(pkg.price)}`;
                        select.appendChild(opt);
                    });
                }
            } catch (e) {
                console.error('Error loading packages for modal:', e);
            }

            // Reset form
            document.getElementById('addBookingForm').reset();
            document.getElementById('manualAmountPaid').value = 0;

            // Open modal
            document.getElementById('addBookingModal').classList.add('show');
        }

        // Close Manual Booking Modal
        function closeAddBookingModal() {
            document.getElementById('addBookingModal').classList.remove('show');
        }

        // Submit Manual Booking
        async function submitManualBooking(e) {
            e.preventDefault();

            const customerName = document.getElementById('manualCustName').value.trim();
            const customerUsername = document.getElementById('manualCustUsername').value.trim();
            const packageId = document.getElementById('manualPackageId').value;
            const bookingDate = document.getElementById('manualBookingDate').value;
            const address = document.getElementById('manualAddress').value.trim();
            const payStatus = document.getElementById('manualPayStatus').value;
            const amountPaid = document.getElementById('manualAmountPaid').value;

            if (!customerUsername || !packageId || !bookingDate) {
                alert('Mohon isi Username/No WA, Paket, dan Tanggal Booking!');
                return;
            }

            try {
                const formData = new FormData();
                formData.append('customer_name', customerName);
                formData.append('customer_username', customerUsername);
                formData.append('package_id', packageId);
                formData.append('booking_date', bookingDate);
                formData.append('address', address);
                formData.append('payment_status', payStatus);
                formData.append('amount_paid', amountPaid);

                const res = await fetch('admin_dashboard.php?action=add_manual_booking', {
                    method: 'POST',
                    body: formData
                });
                const data = await res.json();

                if (data.status === 'success') {
                    alert(data.message || 'Pesanan manual berhasil ditambahkan!');
                    closeAddBookingModal();
                    loadBookings();
                    fetchStats();
                } else {
                    alert('Gagal: ' + (data.message || 'Terjadi kesalahan'));
                }
            } catch (e) {
                console.error('Error submitting manual booking:', e);
                alert('Terjadi kesalahan saat menyimpan pesanan.');
            }
        }

        function escapeHTML(str) {
            return str.replace(/[&<>'"]/g, 
                tag => ({
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    "'": '&#39;',
                    '"': '&quot;'
                }[tag] || tag)
            );
        }

        window.addEventListener('DOMContentLoaded', () => {
            fetchStats();
            loadCustomers();
            
            sidebarInterval = setInterval(() => {
                loadCustomers();
                fetchStats();
            }, 5000);
        });
    </script>
</body>
</html>
