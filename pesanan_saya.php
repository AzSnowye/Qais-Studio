<?php
session_start();
require_once 'config.php';

// Authentication Check: Must be logged in as customer
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || $_SESSION['role'] !== 'customer') {
    header("Location: index.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];

$upload_error = '';
$upload_success = '';

// Handle Upload Payment Proof
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'upload_payment_proof') {
    $booking_id = intval($_POST['booking_id'] ?? 0);
    
    if ($booking_id && isset($_FILES['payment_proof']) && $_FILES['payment_proof']['error'] === UPLOAD_ERR_OK) {
        if (!is_dir('uploads')) {
            mkdir('uploads', 0777, true);
        }
        
        $file_tmp = $_FILES['payment_proof']['tmp_name'];
        $file_name = time() . '_' . basename($_FILES['payment_proof']['name']);
        $target_file = 'uploads/' . $file_name;
        
        // Validate image
        $check = getimagesize($file_tmp);
        if ($check !== false) {
            if (move_uploaded_file($file_tmp, $target_file)) {
                if ($pdo) {
                    $stmt = $pdo->prepare("UPDATE bookings SET payment_proof = ? WHERE id = ? AND customer_id = ?");
                    if ($stmt->execute([$target_file, $booking_id, $user_id])) {
                        $upload_success = "Bukti transfer berhasil diunggah! Staf kami akan memverifikasi pembayaran Anda.";
                    } else {
                        $upload_error = "Gagal menyimpan rincian bukti transfer ke database.";
                    }
                } else {
                    $upload_error = "Database tidak terhubung.";
                }
            } else {
                $upload_error = "Gagal memindahkan file yang diunggah.";
            }
        } else {
            $upload_error = "Berkas yang dipilih bukan gambar yang valid.";
        }
    } else {
        $upload_error = "Terjadi kesalahan pengunggahan atau file tidak terpilih.";
    }
}

// Load user bookings
$my_bookings = [];
if ($pdo) {
    try {
        $stmt_b = $pdo->prepare("
            SELECT b.*, p.name as package_name, p.price 
            FROM bookings b 
            JOIN packages p ON b.package_id = p.id 
            WHERE b.customer_id = ? 
            ORDER BY b.created_at DESC
        ");
        $stmt_b->execute([$user_id]);
        $my_bookings = $stmt_b->fetchAll();
    } catch (PDOException $e) {
        $my_bookings = [];
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pemesanan Saya - Qais Photo Studio</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .bookings-page-container {
            min-height: calc(100vh - 400px);
            padding-top: 120px;
            padding-bottom: 50px;
        }
        .table-card-new {
            background: var(--white);
            border-radius: var(--radius);
            padding: 2.5rem;
            box-shadow: var(--shadow-sm);
            border: 1px solid rgba(87, 121, 147, 0.1);
            margin-top: 2rem;
        }
        .alert-toast-inline {
            padding: 1rem;
            border-radius: 12px;
            margin-bottom: 1.5rem;
            font-size: 0.9rem;
            font-weight: 500;
        }
        .alert-toast-inline.success {
            background-color: #d1fae5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }
        .alert-toast-inline.error {
            background-color: #fee2e2;
            color: #991b1b;
            border: 1px solid #fca5a5;
        }
        .qris-payment-card {
            background: linear-gradient(135deg, #f0fdf4 0%, #ecfdf5 50%, #f0fdfa 100%);
            border: 1.5px solid #a7f3d0;
            border-radius: 16px;
            padding: 2rem;
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 2rem;
        }
        .qris-img-wrap {
            flex-shrink: 0;
            background: white;
            padding: 12px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            cursor: pointer;
            transition: transform 0.2s ease;
        }
        .qris-img-wrap:hover {
            transform: scale(1.03);
        }
        .qris-img-wrap img {
            width: 130px;
            height: 130px;
            display: block;
            border-radius: 6px;
        }
        .qris-info h3 {
            margin: 0 0 8px 0;
            color: #065f46;
            font-size: 1.15rem;
            text-align: left;
        }
        .qris-info p {
            margin: 0 0 6px 0;
            font-size: 0.9rem;
            color: #374151;
            text-align: left;
        }
        .qris-info .qris-steps {
            margin-top: 10px;
            padding-left: 1.25rem;
            font-size: 0.85rem;
            color: #4b5563;
        }
        .qris-info .qris-steps li {
            margin-bottom: 4px;
        }
        .qris-modal-overlay {
            display: none;
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(0,0,0,0.7);
            z-index: 9999;
            justify-content: center;
            align-items: center;
            cursor: pointer;
        }
        .qris-modal-overlay.show {
            display: flex;
        }
        .qris-modal-content {
            background: white;
            padding: 2rem;
            border-radius: 16px;
            text-align: center;
            max-width: 380px;
            width: 90%;
            cursor: default;
            box-shadow: 0 25px 50px rgba(0,0,0,0.25);
        }
        .qris-modal-content img {
            width: 280px;
            height: 280px;
            display: block;
            margin: 0 auto 1rem;
            border-radius: 8px;
        }
        .qris-modal-content h3 {
            margin: 0 0 5px;
            color: #065f46;
        }
        .qris-modal-content p {
            font-size: 0.85rem;
            color: #6b7280;
            margin: 0;
        }
        .btn-qris-small {
            background: #059669;
            color: white;
            border: none;
            padding: 0.3rem 0.6rem;
            border-radius: 6px;
            font-size: 0.7rem;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.2s;
        }
        .btn-qris-small:hover {
            background: #047857;
        }
    </style>
</head>
<body>

    <!-- Navbar -->
    <nav class="navbar scrolled" id="navbar">
        <div class="container nav-container">
            <a href="index.php" class="logo">
                <img src="assets/logo.jpg" alt="Qais Studio Logo" style="height: 50px; display: block; border-radius: 8px;">
            </a>
            <ul class="nav-links">
                <li><a href="index.php#beranda">Beranda</a></li>
                <li><a href="index.php#portofolio">Portofolio</a></li>
                <li><a href="index.php#galeri">Galeri</a></li>
                <li><a href="index.php#harga">Layanan & Harga</a></li>
                <li><a href="kontak.php">Kontak</a></li>
                <li><a href="pesanan_saya.php" style="color: var(--teal-primary); font-weight: 700;">Pemesanan Saya</a></li>
                <li><a href="index.php?action=logout" class="btn btn-outline" style="padding: 0.5rem 1.5rem;">Logout (<?php echo htmlspecialchars($username); ?>)</a></li>
            </ul>
        </div>
    </nav>

    <main class="container bookings-page-container">
        <h2>Pemesanan Saya</h2>
        <p style="text-align: center; max-width: 600px; margin: 0 auto;">Pantau status pengerjaan pemotretan Anda, unggah bukti pembayaran transfer DP/Lunas, serta cetak bukti pembayaran digital.</p>
        
        <div class="table-card-new">
            <?php if (!empty($upload_success)): ?>
                <div class="alert-toast-inline success">
                    ✨ <?php echo htmlspecialchars($upload_success); ?>
                </div>
            <?php endif; ?>
            <?php if (!empty($upload_error)): ?>
                <div class="alert-toast-inline error">
                    ⚠️ <?php echo htmlspecialchars($upload_error); ?>
                </div>
            <?php endif; ?>

            <!-- QRIS Payment Info -->
            <div class="qris-payment-card">
                <div class="qris-img-wrap" onclick="openQrisModal()" title="Klik untuk memperbesar">
                    <img src="assets/qr_img.png" alt="QRIS Qais Studio">
                </div>
                <div class="qris-info">
                    <h3>💳 Pembayaran via QRIS</h3>
                    <p>Scan kode QR di samping menggunakan aplikasi e-wallet atau mobile banking Anda untuk melakukan pembayaran DP atau Pelunasan.</p>
                    <ol class="qris-steps">
                        <li>Buka aplikasi pembayaran (GoPay, OVO, DANA, ShopeePay, dll)</li>
                        <li>Scan kode QRIS atau klik gambar QR untuk memperbesar</li>
                        <li>Masukkan nominal pembayaran sesuai paket</li>
                        <li>Selesaikan pembayaran, lalu <strong>unggah bukti transfer</strong> di tabel bawah</li>
                    </ol>
                </div>
            </div>

            <div class="table-responsive" style="overflow-x: auto; width: 100%;">
                <table style="width: 100%; border-collapse: collapse; text-align: left;">
                    <thead>
                        <tr style="background-color: var(--teal-light); color: var(--teal-dark);">
                            <th style="padding: 1rem; border-bottom: 1px solid #cbd5e1; font-weight: 600;">Booking ID</th>
                            <th style="padding: 1rem; border-bottom: 1px solid #cbd5e1; font-weight: 600;">Paket Foto</th>
                            <th style="padding: 1rem; border-bottom: 1px solid #cbd5e1; font-weight: 600;">Tanggal Booking</th>
                            <th style="padding: 1rem; border-bottom: 1px solid #cbd5e1; font-weight: 600;">Alamat</th>
                            <th style="padding: 1rem; border-bottom: 1px solid #cbd5e1; font-weight: 600;">Status Proses</th>
                            <th style="padding: 1rem; border-bottom: 1px solid #cbd5e1; font-weight: 600;">Status Pembayaran</th>
                            <th style="padding: 1rem; border-bottom: 1px solid #cbd5e1; font-weight: 600;">Bukti Transfer</th>
                            <th style="padding: 1rem; border-bottom: 1px solid #cbd5e1; font-weight: 600;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($my_bookings)): ?>
                            <tr>
                                <td colspan="8" style="text-align: center; padding: 2rem; color: var(--text-light);">Anda belum melakukan pemesanan apa pun.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($my_bookings as $mb): 
                                $statusClass = 'menunggu';
                                if ($mb['status'] === 'Sedang Diproses') $statusClass = 'proses';
                                else if ($mb['status'] === 'Selesai') $statusClass = 'selesai';
                                else if ($mb['status'] === 'Batal') $statusClass = 'batal';

                                $payStatusClass = 'batal';
                                if ($mb['payment_status'] === 'DP Terverifikasi') $payStatusClass = 'proses';
                                else if ($mb['payment_status'] === 'Lunas Terverifikasi') $payStatusClass = 'selesai';
                            ?>
                                <tr>
                                    <td style="padding: 1rem; border-bottom: 1px solid #e2e8f0;">#BOOK-<?php echo $mb['id']; ?></td>
                                    <td style="padding: 1rem; border-bottom: 1px solid #e2e8f0;"><strong><?php echo htmlspecialchars($mb['package_name']); ?></strong><br><span style="font-size: 0.8rem; color: var(--text-light);">Rp <?php echo number_format($mb['price']); ?></span></td>
                                    <td style="padding: 1rem; border-bottom: 1px solid #e2e8f0;"><?php echo $mb['booking_date']; ?></td>
                                    <td style="padding: 1rem; border-bottom: 1px solid #e2e8f0; font-size: 0.85rem;"><?php echo htmlspecialchars($mb['address'] ?? '-'); ?></td>
                                    <td style="padding: 1rem; border-bottom: 1px solid #e2e8f0;">
                                        <span class="badge-status <?php echo $statusClass; ?>">
                                            <?php echo $mb['status']; ?>
                                        </span>
                                    </td>
                                    <td style="padding: 1rem; border-bottom: 1px solid #e2e8f0;">
                                        <span class="badge-status <?php echo $payStatusClass; ?>">
                                            <?php echo $mb['payment_status']; ?>
                                        </span>
                                    </td>
                                    <td style="padding: 1rem; border-bottom: 1px solid #e2e8f0;">
                                        <?php if ($mb['payment_proof']): ?>
                                            <span style="color: #059669; font-size: 0.85rem; font-weight: 500;">Sudah Diunggah</span><br>
                                            <a href="<?php echo htmlspecialchars($mb['payment_proof']); ?>" target="_blank" style="font-size: 0.75rem; color: var(--teal-primary); text-decoration: underline;">Lihat Bukti</a>
                                        <?php else: ?>
                                            <div style="display: flex; flex-direction: column; gap: 5px;">
                                                <button type="button" class="btn-qris-small" onclick="openQrisModal()">📱 Scan QRIS</button>
                                                <form method="POST" action="pesanan_saya.php" enctype="multipart/form-data" style="display: flex; gap: 5px; align-items: center;">
                                                    <input type="hidden" name="action" value="upload_payment_proof">
                                                    <input type="hidden" name="booking_id" value="<?php echo $mb['id']; ?>">
                                                    <input type="file" name="payment_proof" accept="image/*" required style="font-size: 0.75rem; max-width: 140px;">
                                                    <button type="submit" class="btn btn-primary" style="padding: 0.35rem 0.75rem; font-size: 0.75rem; border-radius: 6px;">Unggah</button>
                                                </form>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td style="padding: 1rem; border-bottom: 1px solid #e2e8f0;">
                                        <?php if ($mb['payment_status'] !== 'Belum Bayar'): ?>
                                            <a href="receipt.php?id=<?php echo $mb['id']; ?>" target="_blank" class="btn btn-outline" style="padding: 0.4rem 0.8rem; font-size: 0.75rem; border-radius: 6px;">Cetak Kuitansi</a>
                                        <?php else: ?>
                                            <span style="font-size: 0.8rem; color: var(--text-light);">Menunggu DP</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="footer-new" id="kontak">
        <div class="container footer-grid-new">
            <div class="footer-col-brand">
                <img src="assets/logo.jpg" alt="Qais Logo" class="footer-logo-img">
                <p class="footer-desc">Mengabadikan setiap kehangatan momen berharga Anda dengan standar lensa artistik dan kualitas cetak premium terbaik.</p>
            </div>
            <div class="footer-col-links">
                <h3>Navigasi</h3>
                <ul>
                    <li><a href="index.php#beranda">Beranda</a></li>
                    <li><a href="index.php#portofolio">Portofolio</a></li>
                    <li><a href="index.php#harga">Paket & Layanan</a></li>
                    <li><a href="kontak.php">Kontak</a></li>
                </ul>
            </div>
            <div class="footer-col-contact">
                <h3>Hubungi Kami</h3>
                <div class="footer-contact-item">
                    <span class="icon">📍</span>
                    <div class="text location-details">
                        <strong>Studio Utama Qais Studio</strong>
                        <span>Perumahan Studio Indah Blok A/12, Kota Bekasi</span>
                        <a href="https://maps.google.com" target="_blank">Lihat Google Maps &raquo;</a>
                    </div>
                </div>
                <div class="footer-contact-item">
                    <span class="icon">💬</span>
                    <span class="text">WhatsApp: +62 815-8697-6668</span>
                </div>
            </div>
        </div>
        <div class="footer-bottom-new">
            <p>&copy; 2026 Qais Photo Studio. All rights reserved.</p>
        </div>
    </footer>

    <!-- QRIS Modal Popup -->
    <div class="qris-modal-overlay" id="qrisModal" onclick="closeQrisModal()">
        <div class="qris-modal-content" onclick="event.stopPropagation()">
            <img src="assets/qr_img.png" alt="QRIS Qais Studio">
            <h3>Scan untuk Bayar</h3>
            <p>QRIS - Qais Photo Studio</p>
            <p style="margin-top: 8px; font-size: 0.8rem;">Gunakan GoPay, OVO, DANA, ShopeePay, atau Mobile Banking</p>
            <button onclick="closeQrisModal()" class="btn btn-primary" style="margin-top: 1rem; padding: 0.5rem 2rem; border-radius: 8px; font-size: 0.85rem;">Tutup</button>
        </div>
    </div>

    <script>
        function openQrisModal() {
            document.getElementById('qrisModal').classList.add('show');
        }
        function closeQrisModal() {
            document.getElementById('qrisModal').classList.remove('show');
        }
    </script>

</body>
</html>
