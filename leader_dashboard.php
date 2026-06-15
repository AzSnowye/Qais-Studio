<?php
session_start();
require_once 'config.php';

// Authentication Check: Must be leader (Pimpinan)
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || $_SESSION['role'] !== 'leader') {
    header("Location: index.php");
    exit;
}

$leader_username = $_SESSION['username'];

// Get active filters
$selected_month = $_GET['month'] ?? date('Y-m');

// Revenue summary querying
$stmt_rev = $pdo->prepare("
    SELECT SUM(amount_paid) as total_revenue, COUNT(*) as total_bookings,
           SUM(CASE WHEN payment_status = 'Lunas Terverifikasi' THEN 1 ELSE 0 END) as fully_paid_count,
           SUM(CASE WHEN payment_status = 'DP Terverifikasi' THEN 1 ELSE 0 END) as dp_count
    FROM bookings
    WHERE DATE_FORMAT(created_at, '%Y-%m') = ?
");
$stmt_rev->execute([$selected_month]);
$stats = $stmt_rev->fetch();

$total_revenue = $stats['total_revenue'] ?? 0;
$total_bookings = $stats['total_bookings'] ?? 0;
$fully_paid_count = $stats['fully_paid_count'] ?? 0;
$dp_count = $stats['dp_count'] ?? 0;

// Monthly sales lists
$stmt_list = $pdo->prepare("
    SELECT b.*, u.username, p.name as package_name, p.price as package_price
    FROM bookings b
    JOIN users u ON b.customer_id = u.id
    JOIN packages p ON b.package_id = p.id
    WHERE DATE_FORMAT(b.created_at, '%Y-%m') = ?
    ORDER BY b.created_at DESC
");
$stmt_list->execute([$selected_month]);
$bookings = $stmt_list->fetchAll();

// Get package sales distribution chart stats
$stmt_dist = $pdo->prepare("
    SELECT p.name as package_name, COUNT(b.id) as qty, SUM(b.amount_paid) as revenue
    FROM bookings b
    JOIN packages p ON b.package_id = p.id
    WHERE DATE_FORMAT(b.created_at, '%Y-%m') = ?
    GROUP BY p.id
    ORDER BY qty DESC
");
$stmt_dist->execute([$selected_month]);
$distribution = $stmt_dist->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Pimpinan - Laporan Keuangan Qais Studio</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        :root {
            --admin-bg: #f8fafc;
        }
        body {
            background-color: var(--admin-bg);
            color: var(--text-main);
            min-height: 100vh;
        }
        .leader-navbar {
            background-color: var(--white);
            border-bottom: 1px solid rgba(87, 121, 147, 0.15);
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: var(--shadow-sm);
        }
        .leader-logo {
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--teal-dark);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .leader-logo img {
            height: 38px;
            border-radius: 8px;
        }
        .leader-user {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        .container-report {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 1.5rem;
        }
        .report-header {
            background: white;
            border-radius: var(--radius);
            border: 1px solid rgba(87, 121, 147, 0.1);
            padding: 2rem;
            margin-bottom: 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1.5rem;
        }
        .report-header h1 {
            font-size: 1.75rem;
            margin: 0;
            color: var(--text-main);
            text-align: left;
        }
        .filter-form {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .filter-input {
            padding: 0.6rem 1rem;
            border: 1.5px solid #cbd5e1;
            border-radius: 8px;
            font-size: 0.95rem;
            outline: none;
        }
        .filter-input:focus {
            border-color: var(--teal-primary);
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        .stat-box {
            background: white;
            border-radius: var(--radius);
            padding: 1.75rem;
            border: 1px solid rgba(87, 121, 147, 0.1);
            box-shadow: var(--shadow-sm);
        }
        .stat-box.highlight {
            background: linear-gradient(135deg, var(--teal-dark) 0%, #1a3c61 100%);
            color: white;
        }
        .stat-box h3 {
            margin: 0 0 10px 0;
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #64748b;
        }
        .stat-box.highlight h3 {
            color: rgba(255, 255, 255, 0.8);
        }
        .stat-value {
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 5px;
        }
        .stat-desc {
            font-size: 0.8rem;
            color: var(--text-light);
        }
        .stat-box.highlight .stat-desc {
            color: rgba(255, 255, 255, 0.7);
        }
        .grid-charts {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        @media (max-width: 900px) {
            .grid-charts {
                grid-template-columns: 1fr;
            }
        }
        .chart-card {
            background: white;
            border-radius: var(--radius);
            padding: 2rem;
            border: 1px solid rgba(87, 121, 147, 0.1);
            box-shadow: var(--shadow-sm);
        }
        .chart-card h2 {
            font-size: 1.25rem;
            margin-bottom: 1.5rem;
            color: var(--text-main);
            text-align: left;
        }
        .distribution-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        .dist-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-bottom: 10px;
            border-bottom: 1px solid #f1f5f9;
        }
        .dist-name {
            font-weight: 600;
            font-size: 0.95rem;
        }
        .dist-qty {
            background-color: var(--teal-light);
            color: var(--teal-primary);
            padding: 3px 10px;
            border-radius: 20px;
            font-weight: 700;
            font-size: 0.8rem;
        }
        .dist-rev {
            font-weight: 700;
            font-size: 0.95rem;
        }
        .table-card {
            background: white;
            border-radius: var(--radius);
            padding: 2rem;
            border: 1px solid rgba(87, 121, 147, 0.1);
            box-shadow: var(--shadow-sm);
        }
        .table-card h2 {
            font-size: 1.25rem;
            margin-bottom: 1.5rem;
            color: var(--text-main);
            text-align: left;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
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
        .badge-status {
            padding: 0.35rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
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
        @media print {
            .leader-navbar, .filter-form, .btn-print-report {
                display: none !important;
            }
            body {
                background: white;
                padding: 0;
            }
            .container-report {
                margin: 0;
                padding: 0;
                max-width: 100%;
            }
            .report-header, .stat-box, .chart-card, .table-card {
                border: none !important;
                box-shadow: none !important;
                padding: 1rem 0 !important;
            }
        }
    </style>
</head>
<body>

    <!-- Header Panel Pimpinan -->
    <header class="leader-navbar">
        <div class="leader-logo">
            <img src="assets/logo.jpg" alt="Qais Logo">
            <span>QAIS STUDIO — Pimpinan Panel</span>
        </div>
        
        <div class="leader-user">
            <span>Pimpinan: <strong><?php echo htmlspecialchars($leader_username); ?></strong></span>
            <a href="index.php?action=logout" class="btn btn-outline" style="padding: 0.4rem 1.2rem; font-size: 0.85rem; border-radius: 8px;">Logout</a>
        </div>
    </header>

    <main class="container-report">
        <!-- Filter and Print Options -->
        <div class="report-header">
            <div>
                <h1>Laporan Kinerja & Pendapatan Bulanan</h1>
                <p style="margin: 5px 0 0 0; color: var(--text-light);">Laporan otomatis real-time pendapatan pemesanan jasa fotografi.</p>
            </div>
            <div style="display: flex; gap: 10px; align-items: center;">
                <form class="filter-form" method="GET" action="leader_dashboard.php">
                    <input type="month" name="month" class="filter-input" value="<?php echo $selected_month; ?>" onchange="this.form.submit()">
                </form>
                <button onclick="window.print()" class="btn btn-primary btn-print-report" style="padding: 0.6rem 1.2rem; font-size: 0.95rem; border-radius: 8px;">🖨️ Cetak Laporan</button>
            </div>
        </div>

        <!-- Metrics Cards -->
        <div class="stats-grid">
            <div class="stat-box highlight">
                <h3>Total Pendapatan Bersih</h3>
                <div class="stat-value">Rp <?php echo number_format($total_revenue, 0, ',', '.'); ?></div>
                <div class="stat-desc">Akumulasi pembayaran terverifikasi di bulan ini</div>
            </div>
            <div class="stat-box">
                <h3>Total Booking Masuk</h3>
                <div class="stat-value"><?php echo $total_bookings; ?></div>
                <div class="stat-desc">Seluruh transaksi booking (termasuk batal)</div>
            </div>
            <div class="stat-box">
                <h3>Lunas Terbayar</h3>
                <div class="stat-value"><?php echo $fully_paid_count; ?></div>
                <div class="stat-desc">Pemesanan dengan status Lunas Terverifikasi</div>
            </div>
            <div class="stat-box">
                <h3>Pembayaran DP</h3>
                <div class="stat-value"><?php echo $dp_count; ?></div>
                <div class="stat-desc">Pemesanan dengan status uang muka terverifikasi</div>
            </div>
        </div>

        <!-- Charts / Distributions -->
        <div class="grid-charts">
            <div class="chart-card" style="grid-column: 1 / -1;">
                <h2>Proporsi & Penjualan Paket Foto</h2>
                <div class="distribution-list">
                    <?php if (empty($distribution)): ?>
                        <p style="text-align: center; color: var(--text-light);">Belum ada data distribusi penjualan paket di periode ini.</p>
                    <?php else: ?>
                        <div style="display: flex; font-weight: bold; padding-bottom: 8px; border-bottom: 2px solid #cbd5e1; justify-content: space-between;">
                            <span style="flex: 2;">Nama Paket</span>
                            <span style="flex: 1; text-align: center;">Jumlah Penjualan</span>
                            <span style="flex: 1; text-align: right;">Total Omzet Jasa</span>
                        </div>
                        <?php foreach ($distribution as $dist): ?>
                            <div style="display: flex; align-items: center; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid #e2e8f0;">
                                <span style="flex: 2; font-weight: 600;"><?php echo htmlspecialchars($dist['package_name']); ?></span>
                                <span style="flex: 1; text-align: center;"><span class="dist-qty"><?php echo $dist['qty']; ?> Booking</span></span>
                                <span style="flex: 1; text-align: right; font-weight: 700; color: var(--teal-primary);">Rp <?php echo number_format($dist['revenue'], 0, ',', '.'); ?></span>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Detailed Transactions List -->
        <div class="table-card">
            <h2>Rincian Transaksi Transaksi Periode: <?php echo date('F Y', strtotime($selected_month . '-01')); ?></h2>
            <div style="overflow-x: auto;">
                <table>
                    <thead>
                        <tr>
                            <th>ID Booking</th>
                            <th>Pelanggan</th>
                            <th>Paket Jasa</th>
                            <th>Tanggal Pemotretan</th>
                            <th>Status Transaksi</th>
                            <th>Status Bayar</th>
                            <th style="text-align: right;">Jumlah Dibayar</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($bookings)): ?>
                            <tr>
                                <td colspan="7" style="text-align: center; color: var(--text-light); padding: 2rem;">Tidak ada transaksi terekam pada bulan ini.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($bookings as $b): 
                                $statusClass = 'menunggu';
                                if ($b['status'] === 'Sedang Diproses') $statusClass = 'proses';
                                else if ($b['status'] === 'Selesai') $statusClass = 'selesai';
                                else if ($b['status'] === 'Batal') $statusClass = 'batal';

                                $payStatusClass = 'batal';
                                if ($b['payment_status'] === 'DP Terverifikasi') $payStatusClass = 'proses';
                                else if ($b['payment_status'] === 'Lunas Terverifikasi') $payStatusClass = 'selesai';
                            ?>
                                <tr>
                                    <td>#BOOK-<?php echo $b['id']; ?></td>
                                    <td><strong><?php echo htmlspecialchars($b['username']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($b['package_name']); ?></td>
                                    <td><?php echo date('d M Y', strtotime($b['booking_date'])); ?></td>
                                    <td><span class="badge-status <?php echo $statusClass; ?>"><?php echo $b['status']; ?></span></td>
                                    <td><span class="badge-status <?php echo $payStatusClass; ?>"><?php echo $b['payment_status']; ?></span></td>
                                    <td style="text-align: right; font-weight: 700;">Rp <?php echo number_format($b['amount_paid'], 0, ',', '.'); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

</body>
</html>
