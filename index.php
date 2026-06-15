<?php
session_start();
require_once 'config.php';

$login_error = '';
$login_success = false;
$register_error = '';
$register_success = '';
$forgot_error = '';
$forgot_success = '';

// Load packages dynamically
$packages = [];
if ($pdo) {
    try {
        $packages = $pdo->query("SELECT * FROM packages ORDER BY price ASC")->fetchAll();
    } catch (PDOException $e) {
        $packages = [];
    }
}

// Handle Form Submissions (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    // LOGIN
    if ($_POST['action'] === 'login') {
        $username = trim($_POST['username'] ?? '');
        $password = trim($_POST['password'] ?? '');

        if ($pdo) {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
            $stmt->execute([$username]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                $_SESSION['loggedin'] = true;
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];
                $login_success = true;
                
                if ($user['role'] === 'admin') {
                    header("Location: admin_dashboard.php");
                    exit;
                } elseif ($user['role'] === 'leader') {
                    header("Location: leader_dashboard.php");
                    exit;
                }
            } else {
                $login_error = 'Username atau password salah!';
            }
        } else {
            $login_error = 'Koneksi database gagal!';
        }
    }
    
    // REGISTER
    elseif ($_POST['action'] === 'register') {
        $username = trim($_POST['username'] ?? '');
        $password = trim($_POST['password'] ?? '');

        if (empty($username) || empty($password)) {
            $register_error = 'Username dan password tidak boleh kosong!';
        } else {
            if ($pdo) {
                // Check username
                $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
                $stmt->execute([$username]);
                if ($stmt->fetch()) {
                    $register_error = 'Username sudah digunakan!';
                } else {
                    $hashed_pass = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, 'customer')");
                    if ($stmt->execute([$username, $hashed_pass])) {
                        $new_id = $pdo->lastInsertId();
                        $_SESSION['loggedin'] = true;
                        $_SESSION['user_id'] = $new_id;
                        $_SESSION['username'] = $username;
                        $_SESSION['role'] = 'customer';
                        $login_success = true;
                        $register_success = 'Registrasi berhasil! Anda telah masuk otomatis.';
                    } else {
                        $register_error = 'Gagal mendaftar, silakan coba lagi.';
                    }
                }
            } else {
                $register_error = 'Koneksi database gagal!';
            }
        }
    }
    
    // FORGOT PASSWORD
    elseif ($_POST['action'] === 'forgot_password') {
        $username = trim($_POST['username'] ?? '');
        $new_password = trim($_POST['new_password'] ?? '');

        if (empty($username) || empty($new_password)) {
            $forgot_error = 'Semua field wajib diisi!';
        } else {
            if ($pdo) {
                $stmt = $pdo->prepare("SELECT id, role FROM users WHERE username = ?");
                $stmt->execute([$username]);
                $user = $stmt->fetch();

                if ($user) {
                    if ($user['role'] === 'admin') {
                        $forgot_error = 'Tidak diizinkan mengubah password admin.';
                    } else {
                        $hashed_pass = password_hash($new_password, PASSWORD_DEFAULT);
                        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                        if ($stmt->execute([$hashed_pass, $user['id']])) {
                            $forgot_success = 'Password berhasil diubah! Silakan login dengan password baru.';
                        } else {
                            $forgot_error = 'Gagal memperbarui password.';
                        }
                    }
                } else {
                    $forgot_error = 'Username tidak ditemukan!';
                }
            } else {
                $forgot_error = 'Koneksi database gagal!';
            }
        }
    }
    
    // CREATE BOOKING
    elseif ($_POST['action'] === 'create_booking') {
        $package_id = intval($_POST['package_id'] ?? 0);
        $booking_date = trim($_POST['booking_date'] ?? '');
        $booking_address = trim($_POST['address'] ?? '');
        $customer_id = $_SESSION['user_id'] ?? null;

        if ($customer_id && $package_id && !empty($booking_date)) {
            // Validasi: minimal H+7 dari hari ini
            $min_date = date('Y-m-d', strtotime('+7 days'));
            if ($booking_date < $min_date) {
                $_SESSION['booking_error'] = "Tanggal booking minimal 7 hari dari hari ini (paling cepat: " . date('d M Y', strtotime('+7 days')) . "). Silakan pilih tanggal lain.";
                header("Location: index.php");
                exit;
            }

            if ($pdo) {
                // Cek apakah user masih ada di database (bisa hilang setelah rebuild)
                $check_user = $pdo->prepare("SELECT id FROM users WHERE id = ?");
                $check_user->execute([$customer_id]);
                if (!$check_user->fetch()) {
                    // Session tidak valid lagi, paksa logout
                    session_destroy();
                    header("Location: index.php");
                    exit;
                }

                // Get package name
                $stmt_p = $pdo->prepare("SELECT name FROM packages WHERE id = ?");
                $stmt_p->execute([$package_id]);
                $pkg_name = $stmt_p->fetchColumn();
                
                $stmt = $pdo->prepare("INSERT INTO bookings (customer_id, package_id, booking_date, address, status, payment_status, amount_paid) VALUES (?, ?, ?, ?, 'Menunggu', 'Belum Bayar', 0)");
                if ($stmt->execute([$customer_id, $package_id, $booking_date, $booking_address])) {
                    $_SESSION['booking_success'] = "Pemesanan $pkg_name berhasil dibuat! Silakan unggah bukti transfer pembayaran di tab 'Pemesanan Saya' di bawah.";
                    header("Location: index.php?booking=success");
                    exit;
                }
            }
        }
    }

    // UPLOAD PAYMENT PROOF
    elseif ($_POST['action'] === 'upload_payment_proof') {
        $booking_id = intval($_POST['booking_id'] ?? 0);
        $customer_id = $_SESSION['user_id'] ?? null;
        
        if ($booking_id && $customer_id && isset($_FILES['payment_proof']) && $_FILES['payment_proof']['error'] === UPLOAD_ERR_OK) {
            if (!is_dir('uploads')) {
                mkdir('uploads', 0777, true);
            }
            
            $file_tmp = $_FILES['payment_proof']['tmp_name'];
            $file_name = time() . '_' . basename($_FILES['payment_proof']['name']);
            $target_file = 'uploads/' . $file_name;
            
            // Check image
            $check = getimagesize($file_tmp);
            if ($check !== false) {
                if (move_uploaded_file($file_tmp, $target_file)) {
                    if ($pdo) {
                        $stmt = $pdo->prepare("UPDATE bookings SET payment_proof = ? WHERE id = ? AND customer_id = ?");
                        if ($stmt->execute([$target_file, $booking_id, $customer_id])) {
                            $_SESSION['booking_success'] = "Bukti transfer berhasil diunggah! Staf kami akan memverifikasi pembayaran Anda.";
                            header("Location: index.php?booking=success");
                            exit;
                        }
                    }
                }
            }
        }
        $register_error = "Gagal mengunggah bukti pembayaran. Pastikan berkas berupa gambar valid.";
    }
}

// Handle Logout (GET)
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    unset($_SESSION['loggedin']);
    unset($_SESSION['user_id']);
    unset($_SESSION['username']);
    unset($_SESSION['role']);
    unset($_SESSION['guest_id']);
    session_destroy();
    header("Location: index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Website Portofolio Qais Photo Studio. Mengabadikan momen berharga Anda dengan kualitas premium dan estetika minimalis.">
    <title>Qais Photo Studio</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

    <!-- Navbar -->
    <nav class="navbar" id="navbar">
        <div class="container nav-container">
            <a href="#" class="logo">
                <img src="assets/logo.jpg" alt="Qais Studio Logo" style="height: 50px; display: block; border-radius: 8px;">
            </a>
            <ul class="nav-links">
                <li><a href="#beranda">Beranda</a></li>
                <li><a href="#portofolio">Portofolio</a></li>
                <li><a href="#galeri">Galeri</a></li>
                <li><a href="#harga">Layanan & Harga</a></li>
                <li><a href="kontak.php">Kontak</a></li>
                <?php if (isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true): ?>
                    <?php if ($_SESSION['role'] === 'customer'): ?>
                        <li><a href="pesanan_saya.php">Pemesanan Saya</a></li>
                    <?php endif; ?>
                    <li><a href="?action=logout" class="btn btn-outline" style="padding: 0.5rem 1.5rem;">Logout (<?php echo htmlspecialchars($_SESSION['username']); ?>)</a></li>
                <?php else: ?>
                    <li><a href="#" class="btn btn-primary" id="loginBtn" style="color: white; padding: 0.5rem 1.5rem;">Login</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </nav>

    <!-- Hero Section -->
    <section id="beranda" class="hero container">
        <div class="hero-content">
            <div class="hero-text">
                <h1>Abadikan Momen <br><span>Berharga Anda.</span></h1>
                <?php if (isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true): ?>
                    <p>Halo, <strong><?php echo htmlspecialchars($_SESSION['username']); ?></strong>! Selamat datang di Qais Photo Studio. Nikmati akses fitur eksklusif Anda.</p>
                <?php else: ?>
                    <p>Qais Photo Studio menghadirkan layanan fotografi profesional dengan estetika minimalis, elegan, dan kualitas premium untuk setiap momen berharga dalam hidup Anda.</p>
                <?php endif; ?>
                <div class="hero-btns">
                    <a href="#portofolio" class="btn btn-primary">Lihat Portofolio</a>
                    <a href="#harga" class="btn btn-outline">Paket Kami</a>
                </div>
            </div>
            <div class="hero-image">
                <img src="assets/asset1.jpg" alt="Studio Setup Qais Photo Studio">
            </div>
        </div>
    </section>

    <!-- Portfolio Section -->
    <section id="portofolio" class="section container">
        <h2>Karya Kami</h2>
        <p style="text-align: center; max-width: 600px; margin: 0 auto; margin-bottom: 3rem;">Koleksi visual terbaik yang telah kami abadikan dengan penuh dedikasi.</p>
        
        <div class="portfolio-grid">
            <div class="portfolio-item">
                <img src="assets/asset2.jpg" alt="Pre Wedding">
                <div class="portfolio-overlay">
                    <div class="portfolio-info">
                        <h3>Pre Wedding</h3>
                        <p>Minimalist & Natural</p>
                    </div>
                </div>
            </div>
            
            <div class="portfolio-item">
                <img src="assets/asset3.jpg" alt="Wedding">
                <div class="portfolio-overlay">
                    <div class="portfolio-info">
                        <h3>Wedding</h3>
                        <p>Memorable & Elegant</p>
                    </div>
                </div>
            </div>
            
            <div class="portfolio-item">
                <img src="assets/asset6.jpg" alt="Family Photo">
                <div class="portfolio-overlay">
                    <div class="portfolio-info">
                        <h3>Family Photo</h3>
                        <p>Warm & Intimate</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Automatic Sliding Gallery Section -->
    <section id="galeri" class="section-gallery">
        <div class="container">
            <h2>Galeri Foto Studio</h2>
            <p style="text-align: center; max-width: 600px; margin: 0 auto 3rem;">Jelajahi momen-momen indah lainnya yang kami tangkap secara otomatis dan terus bergulir.</p>
        </div>
        
        <div class="slider-container">
            <div class="slider-track">
                <!-- Slide items -->
                <div class="slide-item"><img src="assets/asset1.jpg" alt="Galeri 1"></div>
                <div class="slide-item"><img src="assets/asset2.jpg" alt="Galeri 2"></div>
                <div class="slide-item"><img src="assets/asset3.jpg" alt="Galeri 3"></div>
                <div class="slide-item"><img src="assets/asset4.jpg" alt="Galeri 4"></div>
                <div class="slide-item"><img src="assets/asset5.jpg" alt="Galeri 5"></div>
                <div class="slide-item"><img src="assets/asset6.jpg" alt="Galeri 6"></div>
                <div class="slide-item"><img src="assets/asset7.jpg" alt="Galeri 7"></div>
                <div class="slide-item"><img src="assets/asset8.jpg" alt="Galeri 8"></div>
                <div class="slide-item"><img src="assets/asset9.jpg" alt="Galeri 9"></div>
                <!-- Duplicate for infinite looping -->
                <div class="slide-item"><img src="assets/asset1.jpg" alt="Galeri 1"></div>
                <div class="slide-item"><img src="assets/asset2.jpg" alt="Galeri 2"></div>
                <div class="slide-item"><img src="assets/asset3.jpg" alt="Galeri 3"></div>
                <div class="slide-item"><img src="assets/asset4.jpg" alt="Galeri 4"></div>
                <div class="slide-item"><img src="assets/asset5.jpg" alt="Galeri 5"></div>
                <div class="slide-item"><img src="assets/asset6.jpg" alt="Galeri 6"></div>
                <div class="slide-item"><img src="assets/asset7.jpg" alt="Galeri 7"></div>
                <div class="slide-item"><img src="assets/asset8.jpg" alt="Galeri 8"></div>
                <div class="slide-item"><img src="assets/asset9.jpg" alt="Galeri 9"></div>
            </div>
        </div>
    </section>

    <!-- Pricing Section -->
    <section id="harga" class="pricing">
        <div class="container">
            <h2>Layanan & Paket Harga</h2>
            <p style="text-align: center; margin-bottom: 3rem;">Pilih paket yang sesuai dengan kebutuhan dokumentasi Anda.</p>
            
            <div class="pricing-grid">
                <?php if (empty($packages)): ?>
                    <p style="grid-column: 1/-1; text-align: center; color: var(--text-light);">Belum ada paket layanan foto yang terdaftar.</p>
                <?php else: ?>
                    <?php foreach ($packages as $pkg): ?>
                        <div class="pricing-card" style="<?php echo $pkg['is_best_seller'] ? 'border: 2px solid var(--teal-primary); position: relative;' : ''; ?>">
                            <?php if ($pkg['is_best_seller']): ?>
                                <div style="position: absolute; top: -15px; left: 50%; transform: translateX(-50%); background: var(--teal-primary); color: white; padding: 5px 15px; border-radius: 20px; font-size: 0.8rem; font-weight: bold;">BEST SELLER</div>
                            <?php endif; ?>
                            <h3><?php echo htmlspecialchars($pkg['name']); ?></h3>
                            <div class="price">Rp <?php echo number_format($pkg['price'] / 1000, 0); ?><span>k</span></div>
                            <ul class="pricing-features">
                                <?php 
                                $feats = explode(',', $pkg['features']);
                                foreach ($feats as $ft) {
                                    echo "<li>" . htmlspecialchars(trim($ft)) . "</li>";
                                }
                                ?>
                            </ul>
                            <button onclick="bookPackage(<?php echo $pkg['id']; ?>, '<?php echo htmlspecialchars($pkg['name']); ?>')" class="btn <?php echo $pkg['is_best_seller'] ? 'btn-primary' : 'btn-outline'; ?>" style="width: 100%;">Booking Sekarang</button>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </section>



    <!-- Footer -->
    <!-- Footer -->
    <footer class="footer-new" id="kontak">
        <div class="container footer-grid-new">
            <!-- Col 1: Brand Info -->
            <div class="footer-col-brand">
                <img src="assets/logo.jpg" alt="Qais Studio Logo" class="footer-logo-img">
                <p class="footer-desc"><strong>Qais Photo</strong> adalah studio fotografi profesional yang melayani dokumentasi terbaik untuk momen Anda. <br><br>Layanan kami meliputi: <strong>Wedding, Engagement, Birthday Party, dan Wisuda</strong>.</p>
            </div>
            
            <!-- Col 2: Menu -->
            <div class="footer-col-links">
                <h3>Menu</h3>
                <ul>
                    <li><a href="#beranda">Home</a></li>
                    <li><a href="#harga">Paket Foto</a></li>
                    <li><a href="#galeri">Galeri</a></li>
                    <li><a href="#harga">Booking</a></li>
                    <li><a href="kontak.php">Kontak</a></li>
                </ul>
            </div>
            
            <!-- Col 3: Contact Info -->
            <div class="footer-col-contact">
                <h3>Kontak</h3>
                <div class="footer-contact-item">
                    <span class="icon">📞</span>
                    <span class="text">+62 815-8697-6668</span>
                </div>
                <div class="footer-contact-item">
                    <span class="icon">✉️</span>
                    <span class="text">info@qaisphotostudio.com</span>
                </div>
                <div class="footer-contact-item">
                    <span class="icon">📍</span>
                    <div class="location-details">
                        <strong>Studio Qais</strong>
                        <a href="https://www.google.co.id/maps/place/Ratu+Coffee/@-6.1133275,106.6903625,17z/data=!3m1!4b1!4m6!3m5!1s0x2e6a036509a59a5b:0x72a186332f43e18c!8m2!3d-6.1133275!4d106.6929374!16s%2Fg%2F11kwr0pl6f?entry=ttu&g_ep=EgoyMDI2MDYwMS4wIKXMDSoASAFQAw%3D%3D" target="_blank">Lihat Lokasi di Google Maps</a>
                    </div>
                </div>
            </div>
            
            <!-- Col 4: Social Media -->
            <div class="footer-col-social">
                <h3>Sosial Media</h3>
                <div class="footer-social-icons">
                    <a href="https://www.instagram.com/qais_photostudio/" target="_blank" class="social-circle-btn" aria-label="Instagram">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16">
                            <path d="M8 0C5.829 0 5.556.01 4.703.048 3.85.088 3.269.222 2.76.42a3.9 3.9 0 0 0-1.417.923A3.9 3.9 0 0 0 .42 2.76C.222 3.268.087 3.85.048 4.7.01 5.555 0 5.827 0 8.001c0 2.172.01 2.444.048 3.297.04.852.174 1.433.372 1.942.205.526.478.972.923 1.417.444.445.89.719 1.416.923.51.198 1.09.333 1.942.372C5.555 15.99 5.827 16 8 16s2.444-.01 3.298-.048c.851-.04 1.434-.174 1.943-.372a3.9 3.9 0 0 0 1.416-.923c.445-.445.718-.891.923-1.417.197-.509.332-1.09.372-1.942C15.99 10.445 16 10.173 16 8s-.01-2.445-.048-3.299c-.04-.851-.175-1.433-.372-1.941a3.9 3.9 0 0 0-.923-1.417A3.9 3.9 0 0 0 13.24.42c-.51-.198-1.092-.333-1.943-.372C10.443.01 10.172 0 7.999 0zm-.008 1.528c2.146 0 2.4.008 3.248.046.78.035 1.203.166 1.485.276.374.145.64.318.92.598.28.28.453.546.598.92.11.281.24.705.275 1.485.039.843.047 1.096.047 3.231s-.008 2.389-.047 3.232c-.035.78-.166 1.203-.275 1.485a2.5 2.5 0 0 1-.599.919c-.28.28-.546.453-.92.598-.28.11-.704.24-1.485.276-.843.038-1.096.047-3.232.047s-2.39-.009-3.233-.047c-.78-.036-1.203-.166-1.485-.276a2.5 2.5 0 0 1-.92-.598 2.5 2.5 0 0 1-.6-.92c-.109-.281-.24-.705-.275-1.485-.038-.843-.046-1.096-.046-3.233s.008-2.388.046-3.231c.036-.78.166-1.204.276-1.486.145-.373.319-.64.599-.92.28-.28.546-.453.92-.598.282-.11.705-.24 1.485-.276.738-.034 1.024-.044 2.515-.045zm4.988 1.328a.96.96 0 1 0 0 1.92.96.96 0 0 0 0-1.92m-4.27 1.122a4.109 4.109 0 1 0 0 8.217 4.109 4.109 0 0 0 0-8.217m0 1.441a2.667 2.667 0 1 1 0 5.334 2.667 2.667 0 0 1 0-5.334"/>
                        </svg>
                    </a>
                    <a href="https://api.whatsapp.com/send?phone=6281586976668" target="_blank" class="social-circle-btn" aria-label="WhatsApp">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16">
                            <path d="M13.601 2.326A7.85 7.85 0 0 0 7.994 0C3.627 0 .068 3.558.064 7.926c0 1.399.366 2.76 1.057 3.965L0 16l4.204-1.102a7.9 7.9 0 0 0 3.79.949h.004c4.368 0 7.927-3.558 7.93-7.93a7.9 7.9 0 0 0-2.327-5.592M8.004 14.532a6.6 6.6 0 0 1-3.364-.926l-.24-.144-2.5 1.04 1.06-2.435-.157-.251a6.6 6.6 0 0 1-1.005-3.547C2.812 4.195 5.18 1.87 8.005 1.87a5.8 5.8 0 0 1 4.095 1.701 5.8 5.8 0 0 1 1.702 4.099c-.002 3.493-2.33 5.814-5.798 5.814M11.608 9.5a16 16 0 0 0-.154-.077c-.176-.088-.292-.129-.362-.007-.07.122-.3.379-.37.45-.06.072-.121.08-.296-.008a3.5 3.5 0 0 1-1.1-1.22c-.165-.285-.05-.15.14-.35.08-.09.177-.2.23-.27.05-.07.03-.13-.01-.21-.04-.08-.362-.87-.497-1.197-.13-.31-.264-.268-.362-.273-.08-.004-.176-.005-.272-.005a.5.5 0 0 0-.376.177c-.13.15-.495.485-.495 1.185s.51 1.38.58 1.48c.07.1 1.006 1.54 2.435 2.15.34.14.606.23.812.29.34.11.65.1.896.06.27-.04.83-.34 1.01-.67.18-.33.18-.61.12-.67a.5.5 0 0 0-.272-.153"/>
                        </svg>
                    </a>
                    <a href="https://www.tiktok.com/@qais_studio" target="_blank" class="social-circle-btn" aria-label="TikTok">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16">
                            <path d="M9 0h1.98c.144.715.54 1.617 1.235 2.512C12.895 3.389 13.797 4 15 4v2c-1.753 0-3.07-.814-4-1.829V11a5 5 0 1 1-5-5v2a3 3 0 1 0 3 3z"/>
                        </svg>
                    </a>
                    <a href="https://web.facebook.com/rafly.brutal?_rdc=1&_rdr#" target="_blank" class="social-circle-btn" aria-label="Facebook">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16">
                            <path d="M16 8.049c0-4.446-3.582-8.05-8-8.05C3.58 0-.002 3.603-.002 8.05c0 4.017 2.926 7.347 6.75 7.951v-5.625h-2.03V8.05H6.75V6.275c0-2.017 1.195-3.131 3.022-3.131.876 0 1.791.157 1.791.157v1.98h-1.009c-.993 0-1.303.621-1.303 1.258v1.51h2.218l-.354 2.326H9.25V16c3.824-.604 6.75-3.934 6.75-7.951z"/>
                        </svg>
                    </a>
                </div>
            </div>
        </div>
        <div class="footer-bottom-new">
            <p>&copy; 2026 Qais Photo Studio. All rights reserved.</p>
        </div>
    </footer>

    <!-- Login Modal -->
    <div id="loginModal" class="modal <?php echo !empty($login_error) ? 'show' : ''; ?>">
        <div class="modal-content">
            <span class="close-btn" id="closeModalBtn">&times;</span>
            <div class="modal-header">
                <h2>Login ke Qais Studio</h2>
                <p>Masuk untuk melihat galeri eksklusif dan status pemesanan Anda.</p>
            </div>
            <?php if (!empty($login_error)): ?>
                <div class="login-error-msg" style="color: #ef4444; background-color: #fee2e2; padding: 0.75rem 1rem; border-radius: 12px; margin-bottom: 1.5rem; text-align: center; font-size: 0.9rem; border: 1px solid #fca5a5;">
                    <?php echo htmlspecialchars($login_error); ?>
                </div>
            <?php endif; ?>
            <form id="loginForm" method="POST" action="index.php" class="modal-form">
                <input type="hidden" name="action" value="login">
                <div class="form-group">
                    <label for="username">Email atau Username</label>
                    <input type="text" name="username" id="username" placeholder="Masukkan email atau username" required>
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" name="password" id="password" placeholder="Masukkan password" required>
                </div>
                <div class="form-options">
                    <label class="remember-me">
                        <input type="checkbox"> Ingat saya
                    </label>
                    <a href="#" class="forgot-pass" id="openForgotBtn">Lupa Password?</a>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Masuk</button>
            </form>
            <div class="modal-footer">
                <p>Belum punya akun? <a href="#" class="signup-link" id="openRegisterBtn">Daftar Sekarang</a></p>
            </div>
        </div>
    </div>

    <!-- Register Modal -->
    <div id="registerModal" class="modal <?php echo !empty($register_error) || !empty($register_success) ? 'show' : ''; ?>">
        <div class="modal-content">
            <span class="close-btn" id="closeRegisterModalBtn">&times;</span>
            <div class="modal-header">
                <h2>Daftar Akun Baru</h2>
                <p>Buat akun Qais Studio Anda sekarang secara gratis.</p>
            </div>
            <?php if (!empty($register_error)): ?>
                <div class="error-msg" style="color: #ef4444; background-color: #fee2e2; padding: 0.75rem 1rem; border-radius: 12px; margin-bottom: 1.5rem; text-align: center; font-size: 0.9rem; border: 1px solid #fca5a5;">
                    <?php echo htmlspecialchars($register_error); ?>
                </div>
            <?php endif; ?>
            <?php if (!empty($register_success)): ?>
                <div class="success-msg" style="color: #0f766e; background-color: #ccfbf1; padding: 0.75rem 1rem; border-radius: 12px; margin-bottom: 1.5rem; text-align: center; font-size: 0.9rem; border: 1px solid #99f6e4;">
                    <?php echo htmlspecialchars($register_success); ?>
                </div>
            <?php endif; ?>
            <form id="registerForm" method="POST" action="index.php" class="modal-form">
                <input type="hidden" name="action" value="register">
                <div class="form-group">
                    <label for="reg_username">Username</label>
                    <input type="text" name="username" id="reg_username" placeholder="Masukkan username baru" required>
                </div>
                <div class="form-group">
                    <label for="reg_password">Password</label>
                    <input type="password" name="password" id="reg_password" placeholder="Masukkan password baru" required>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Daftar</button>
            </form>
            <div class="modal-footer">
                <p>Sudah punya akun? <a href="#" class="signup-link" id="backToLoginFromReg">Login</a></p>
            </div>
        </div>
    </div>

    <!-- Forgot Password Modal -->
    <div id="forgotModal" class="modal <?php echo !empty($forgot_error) || !empty($forgot_success) ? 'show' : ''; ?>">
        <div class="modal-content">
            <span class="close-btn" id="closeForgotModalBtn">&times;</span>
            <div class="modal-header">
                <h2>Reset Password</h2>
                <p>Masukkan username Anda untuk memperbarui kata sandi.</p>
            </div>
            <?php if (!empty($forgot_error)): ?>
                <div class="error-msg" style="color: #ef4444; background-color: #fee2e2; padding: 0.75rem 1rem; border-radius: 12px; margin-bottom: 1.5rem; text-align: center; font-size: 0.9rem; border: 1px solid #fca5a5;">
                    <?php echo htmlspecialchars($forgot_error); ?>
                </div>
            <?php endif; ?>
            <?php if (!empty($forgot_success)): ?>
                <div class="success-msg" style="color: #0f766e; background-color: #ccfbf1; padding: 0.75rem 1rem; border-radius: 12px; margin-bottom: 1.5rem; text-align: center; font-size: 0.9rem; border: 1px solid #99f6e4;">
                    <?php echo htmlspecialchars($forgot_success); ?>
                </div>
            <?php endif; ?>
            <form id="forgotForm" method="POST" action="index.php" class="modal-form">
                <input type="hidden" name="action" value="forgot_password">
                <div class="form-group">
                    <label for="forgot_username">Username</label>
                    <input type="text" name="username" id="forgot_username" placeholder="Masukkan username Anda" required>
                </div>
                <div class="form-group">
                    <label for="forgot_new_password">Password Baru</label>
                    <input type="password" name="new_password" id="forgot_new_password" placeholder="Masukkan password baru" required>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Simpan Password Baru</button>
            </form>
            <div class="modal-footer">
                <p>Ingat password Anda? <a href="#" class="signup-link" id="backToLoginFromForgot">Login</a></p>
            </div>
        </div>
    </div>

    <!-- Booking Modal -->
    <div id="bookingModal" class="modal">
        <div class="modal-content">
            <span class="close-btn" id="closeBookingModalBtn">&times;</span>
            <div class="modal-header">
                <h2>Booking Layanan Foto</h2>
                <p>Silakan tentukan tanggal pelaksanaan pemotretan Anda.</p>
            </div>
            <form id="bookingForm" method="POST" action="index.php" class="modal-form">
                <input type="hidden" name="action" value="create_booking">
                <input type="hidden" name="package_id" id="bookPackageId" value="">
                <div class="form-group">
                    <label for="bookPackageName">Paket Layanan</label>
                    <input type="text" name="package_name" id="bookPackageName" readonly style="background-color: #e2e8f0; cursor: not-allowed; border-color: #cbd5e1;">
                </div>
                <div class="form-group">
                    <label for="booking_date">Tanggal Booking <span style="font-weight: 400; font-size: 0.8rem; color: var(--text-light);">(minimal H+7 dari hari ini)</span></label>
                    <input type="date" name="booking_date" id="bookingDateInput" required min="<?php echo date('Y-m-d', strtotime('+7 days')); ?>">
                </div>
                <div class="form-group">
                    <label for="booking_address">Alamat Lengkap</label>
                    <input type="text" name="address" id="bookingAddressInput" placeholder="Contoh: Jl. Mawar No. 12, Bekasi Barat" required>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Konfirmasi Booking</button>
            </form>
        </div>
    </div>

    <!-- Floating Chat Widget -->
    <div id="chatWidget" class="chat-widget">
        <!-- Chat Button -->
        <button id="chatToggleBtn" class="chat-toggle-btn" aria-label="Buka Chat">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" width="28" height="28">
                <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 8.25h9m-9 3H12m-9.75 1.51c0 1.6 1.123 2.994 2.707 3.227 1.129.166 2.27.293 3.423.379.35.026.67.21.865.501L12 21l2.755-4.133a1.14 1.14 0 0 1 .865-.501 48.172 48.172 0 0 0 3.423-.379c1.584-.233 2.707-1.626 2.707-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0 0 12 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v5.77Z" />
            </svg>
            <span class="chat-badge" id="chatBadge" style="display: none;">0</span>
        </button>

        <!-- Chat Window -->
        <div id="chatWindow" class="chat-window">
            <div class="chat-header">
                <div class="chat-header-info">
                    <div class="chat-avatar">QS</div>
                    <div>
                        <h3>Chat Qais Studio</h3>
                        <span class="status-indicator online">Online (Aktif)</span>
                    </div>
                </div>
                <button id="closeChatBtn" class="close-chat-btn" aria-label="Tutup Chat">&times;</button>
            </div>
            
            <div id="chatBody" class="chat-body">
                <!-- If user not logged in, show login prompt -->
                <?php if (!isset($_SESSION['loggedin']) && !isset($_SESSION['guest_id'])): ?>
                    <div class="chat-welcome-screen" id="chatGuestScreen">
                        <div class="welcome-icon">💬</div>
                        <h4>Konsultasi Fotografi</h4>
                        <p style="margin-bottom: 0;">Silakan pilih metode chat yang Anda inginkan.</p>
                        
                        <div style="display:flex; flex-direction:column; gap:0.75rem; width:100%; margin-top:0.5rem;">
                            <a href="https://api.whatsapp.com/send?phone=6281586976668" target="_blank" class="btn btn-outline btn-block" style="padding: 0.75rem; border: 2px solid #25D366; color: #25D366; font-weight: 600; display:flex; align-items:center; justify-content:center; gap:8px;">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor" viewBox="0 0 16 16">
                                  <path d="M13.601 2.326A7.85 7.85 0 0 0 7.994 0C3.627 0 .068 3.558.064 7.926c0 1.399.366 2.76 1.057 3.965L0 16l4.204-1.102a7.9 7.9 0 0 0 3.79.949h.004c4.368 0 7.927-3.558 7.93-7.93a7.9 7.9 0 0 0-2.327-5.592M8.004 14.532a6.6 6.6 0 0 1-3.364-.926l-.24-.144-2.5 1.04 1.06-2.435-.157-.251a6.6 6.6 0 0 1-1.005-3.547C2.812 4.195 5.18 1.87 8.005 1.87a5.8 5.8 0 0 1 4.095 1.701 5.8 5.8 0 0 1 1.702 4.099c-.002 3.493-2.33 5.814-5.798 5.814M11.608 9.5a16 16 0 0 0-.154-.077c-.176-.088-.292-.129-.362-.007-.07.122-.3.379-.37.45-.06.072-.121.08-.296-.008a3.5 3.5 0 0 1-1.1-1.22c-.165-.285-.05-.15.14-.35.08-.09.177-.2.23-.27.05-.07.03-.13-.01-.21-.04-.08-.362-.87-.497-1.197-.13-.31-.264-.268-.362-.273-.08-.004-.176-.005-.272-.005a.5.5 0 0 0-.376.177c-.13.15-.495.485-.495 1.185s.51 1.38.58 1.48c.07.1 1.006 1.54 2.435 2.15.34.14.606.23.812.29.34.11.65.1.896.06.27-.04.83-.34 1.01-.67.18-.33.18-.61.12-.67a.5.5 0 0 0-.272-.153"/>
                                </svg>
                                WhatsApp
                            </a>
                            <div style="display:flex; align-items:center; color:var(--text-light); font-size:0.8rem; margin:0.25rem 0;">
                                <div style="flex:1; height:1px; background:rgba(87,121,147,0.15);"></div>
                                <div style="margin:0 10px;">Atau Live Chat</div>
                                <div style="flex:1; height:1px; background:rgba(87,121,147,0.15);"></div>
                            </div>
                            <form id="chatInitForm" style="width: 100%; display: flex; flex-direction: column; gap: 0.5rem;">
                                <input type="text" id="chatGuestName" placeholder="Nama Panggilan Anda" class="form-control" required style="padding: 0.75rem; border-radius: 8px; border: 1px solid rgba(87,121,147,0.25);">
                                <button type="submit" class="btn btn-primary btn-block" style="padding: 0.75rem;">Mulai Live Chat</button>
                            </form>
                        </div>
                        <p style="margin-top: 1rem; font-size: 0.85rem; cursor: pointer; color: var(--teal-primary); font-weight: 500;" id="chatLoginPromptBtn">Punya Akun? Login di sini</p>
                    </div>
                    <div class="chat-messages-container" id="chatMessages" style="display:none;"></div>
                <?php else: ?>
                    <div class="chat-messages-container" id="chatMessages">
                        <div class="message system">
                            <div class="message-text">Halo <?php echo htmlspecialchars($_SESSION['username'] ?? 'Pelanggan'); ?>! Ada yang bisa kami bantu hari ini?</div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Chat Footer (Hidden if not logged in) -->
            <div id="chatFooter" class="chat-footer" style="<?php echo (isset($_SESSION['loggedin']) || isset($_SESSION['guest_id'])) ? '' : 'display:none;'; ?>">
                <form id="chatSendForm">
                    <input type="text" id="chatInput" placeholder="Tulis pesan Anda..." autocomplete="off" required>
                    <button type="submit" class="chat-send-btn" aria-label="Kirim Pesan">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" width="20" height="20">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 12 3.269 3.125A59.769 59.769 0 0 1 21.485 12 59.768 59.768 0 0 1 3.27 20.875L5.999 12Zm0 0h7.5" />
                        </svg>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script>
        const isLoggedIn = <?php echo isset($_SESSION['loggedin']) ? 'true' : 'false'; ?>;
    </script>
    <script src="js/script.js"></script>

    <!-- Pass Login Success State to JS -->
    <?php if ($login_success): ?>
        <script>
            window.addEventListener('DOMContentLoaded', () => {
                showToast("Login Berhasil", "Selamat datang kembali, <?php echo htmlspecialchars($_SESSION['username']); ?>! Anda berhasil masuk.", "success");
            });
        </script>
    <?php endif; ?>

    <!-- Pass Booking Success State to JS -->
    <?php if (isset($_SESSION['booking_success'])): ?>
        <script>
            window.addEventListener('DOMContentLoaded', () => {
                showToast("Booking Berhasil", <?php echo json_encode($_SESSION['booking_success']); unset($_SESSION['booking_success']); ?>, "success");
            });
        </script>
    <?php endif; ?>

    <!-- Pass Booking Error State to JS -->
    <?php if (isset($_SESSION['booking_error'])): ?>
        <script>
            window.addEventListener('DOMContentLoaded', () => {
                showToast("Booking Gagal", <?php echo json_encode($_SESSION['booking_error']); unset($_SESSION['booking_error']); ?>, "error");
            });
        </script>
    <?php endif; ?>
</body>
</html>
