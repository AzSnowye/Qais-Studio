<?php
session_start();
require_once 'config.php';

// Authentication Check: Must be loggedin (customer/admin/leader)
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: index.php");
    exit;
}

$booking_id = intval($_GET['id'] ?? 0);
if ($booking_id <= 0) {
    echo "ID Pemesanan tidak valid.";
    exit;
}

// Fetch booking details
$stmt = $pdo->prepare("
    SELECT b.*, u.username, p.name as package_name, p.price as package_price
    FROM bookings b
    JOIN users u ON b.customer_id = u.id
    JOIN packages p ON b.package_id = p.id
    WHERE b.id = ?
");
$stmt->execute([$booking_id]);
$booking = $stmt->fetch();

if (!$booking) {
    echo "Data pemesanan tidak ditemukan.";
    exit;
}

// Security Check: Customer can only view their own receipt
if ($_SESSION['role'] === 'customer' && intval($booking['customer_id']) !== intval($_SESSION['user_id'])) {
    echo "Anda tidak memiliki akses untuk melihat kuitansi ini.";
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kuitansi Pembayaran #BOOK-<?php echo $booking['id']; ?> - Qais Studio</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f1f5f9;
            color: #1e293b;
            margin: 0;
            padding: 2rem 1rem;
            display: flex;
            justify-content: center;
        }
        .receipt-card {
            background-color: #ffffff;
            max-width: 700px;
            width: 100%;
            border-radius: 12px;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
            padding: 3rem;
            border: 1px solid #e2e8f0;
            position: relative;
        }
        .receipt-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px dashed #e2e8f0;
            padding-bottom: 1.5rem;
            margin-bottom: 2rem;
        }
        .brand-info h1 {
            margin: 0;
            font-size: 1.6rem;
            color: #152f4d; /* Deep Navy */
        }
        .brand-info p {
            margin: 3px 0 0 0;
            font-size: 0.85rem;
            color: #577993; /* Steel Blue */
        }
        .receipt-title {
            text-align: right;
        }
        .receipt-title h2 {
            margin: 0;
            font-size: 1.4rem;
            color: #0d9488; /* Teal Primary */
            text-transform: uppercase;
        }
        .receipt-title p {
            margin: 5px 0 0 0;
            font-size: 0.9rem;
            font-weight: 600;
        }
        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            margin-bottom: 2rem;
        }
        .info-block h3 {
            margin: 0 0 8px 0;
            font-size: 0.9rem;
            text-transform: uppercase;
            color: #64748b;
            letter-spacing: 0.05em;
        }
        .info-block p {
            margin: 0;
            font-weight: 500;
            font-size: 1rem;
        }
        .details-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 2rem;
        }
        .details-table th, .details-table td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
        }
        .details-table th {
            background-color: #f8fafc;
            font-weight: 600;
            color: #475569;
        }
        .payment-summary {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 8px;
            border-top: 2px solid #1e293b;
            padding-top: 1.5rem;
            margin-bottom: 3rem;
        }
        .summary-row {
            display: flex;
            width: 100%;
            max-width: 320px;
            justify-content: space-between;
            font-size: 0.95rem;
        }
        .summary-row.total {
            font-size: 1.25rem;
            font-weight: 700;
            color: #152f4d;
            border-top: 1px solid #e2e8f0;
            padding-top: 8px;
            margin-top: 4px;
        }
        .receipt-footer {
            text-align: center;
            border-top: 1px solid #e2e8f0;
            padding-top: 1.5rem;
            color: #64748b;
            font-size: 0.85rem;
        }
        .btn-print-container {
            margin-top: 2rem;
            display: flex;
            justify-content: center;
        }
        .btn-print {
            background-color: #152f4d;
            color: #ffffff;
            border: none;
            padding: 0.75rem 2rem;
            font-size: 0.95rem;
            font-weight: 600;
            border-radius: 8px;
            cursor: pointer;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);
            transition: all 0.2s ease;
        }
        .btn-print:hover {
            background-color: #1a3c61;
            transform: translateY(-1px);
        }

        /* Print Media Queries */
        @media print {
            body {
                background-color: #ffffff;
                padding: 0;
            }
            .receipt-card {
                box-shadow: none;
                border: none;
                padding: 0;
                max-width: 100%;
            }
            .btn-print-container {
                display: none;
            }
        }
    </style>
</head>
<body>

    <div class="receipt-card">
        <div class="receipt-header">
            <div class="brand-info">
                <h1>QAIS PHOTO STUDIO</h1>
                <p>Jasa Dokumentasi & Fotografi Profesional</p>
                <p>Perumahan Studio Indah Blok A/12, Kota Bekasi</p>
            </div>
            <div class="receipt-title">
                <h2>Kuitansi Digital</h2>
                <p>#REC-<?php echo str_pad($booking['id'], 6, '0', STR_PAD_LEFT); ?></p>
            </div>
        </div>

        <div class="info-grid">
            <div class="info-block">
                <h3>Diberikan Kepada:</h3>
                <p><?php echo htmlspecialchars($booking['username']); ?></p>
                <?php if (!empty($booking['address'])): ?>
                    <p style="font-size: 0.85rem; color: #64748b; margin-top: 3px;">📍 <?php echo htmlspecialchars($booking['address']); ?></p>
                <?php endif; ?>
                <p style="font-size: 0.85rem; color: #64748b; margin-top: 3px;">Pelanggan Qais Studio</p>
            </div>
            <div class="info-block" style="text-align: right;">
                <h3>Tanggal Rincian:</h3>
                <p>Booking: <?php echo date('d M Y', strtotime($booking['booking_date'])); ?></p>
                <p style="font-size: 0.85rem; color: #64748b; margin-top: 3px;">Dibuat: <?php echo date('d M Y H:i', strtotime($booking['created_at'])); ?></p>
            </div>
        </div>

        <table class="details-table">
            <thead>
                <tr>
                    <th>Deskripsi Layanan</th>
                    <th style="text-align: right;">Total Harga</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>
                        <strong><?php echo htmlspecialchars($booking['package_name']); ?></strong><br>
                        <span style="font-size: 0.85rem; color: #64748b;">Pemesanan Slot Sesi Foto Studio/Outdoor</span>
                    </td>
                    <td style="text-align: right;">Rp <?php echo number_format($booking['package_price'], 0, ',', '.'); ?></td>
                </tr>
            </tbody>
        </table>

        <div class="payment-summary">
            <div class="summary-row">
                <span>Subtotal Jasa:</span>
                <span>Rp <?php echo number_format($booking['package_price'], 0, ',', '.'); ?></span>
            </div>
            <div class="summary-row">
                <span>Status Pembayaran:</span>
                <span style="font-weight: 600; color: #0d9488;"><?php echo htmlspecialchars($booking['payment_status']); ?></span>
            </div>
            <div class="summary-row total">
                <span>Jumlah Dibayar:</span>
                <span>Rp <?php echo number_format($booking['amount_paid'], 0, ',', '.'); ?></span>
            </div>
            <?php 
            $sisa = $booking['package_price'] - $booking['amount_paid'];
            if ($sisa > 0): 
            ?>
                <div class="summary-row" style="color: #ef4444; font-weight: 600; margin-top: 5px;">
                    <span>Sisa Tagihan (Pelunasan):</span>
                    <span>Rp <?php echo number_format($sisa, 0, ',', '.'); ?></span>
                </div>
            <?php else: ?>
                <div class="summary-row" style="color: #0f766e; font-weight: 600; margin-top: 5px;">
                    <span>Sisa Tagihan:</span>
                    <span>Lunas Terbayar</span>
                </div>
            <?php endif; ?>
        </div>

        <div class="receipt-footer">
            <p>Terima kasih telah mempercayakan dokumentasi momen berharga Anda bersama Qais Studio.</p>
            <p style="font-size: 0.75rem; margin-top: 10px; color: #94a3b8;">Kuitansi ini sah dicetak secara digital dan diakui oleh manajemen Qais Photo Studio.</p>
        </div>

        <div class="btn-print-container">
            <button class="btn-print" onclick="window.print()">🖨️ Cetak Kuitansi PDF</button>
        </div>
    </div>

</body>
</html>
