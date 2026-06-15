<?php
session_start();
require_once 'config.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Hubungi Qais Photo Studio. Konsultasi gratis untuk foto wisuda, pre-wedding, keluarga, dan produk di studio kami.">
    <title>Kontak - Qais Photo Studio</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .contact-section {
            padding: 8rem 0 6rem;
            text-align: center;
        }
        .contact-header {
            max-width: 800px;
            margin: 0 auto 4rem;
        }
        .contact-header h1 {
            font-size: 2.8rem;
            color: var(--teal-dark);
            margin-bottom: 1.5rem;
        }
        .contact-header p {
            font-size: 1.1rem;
            color: var(--text-light);
            line-height: 1.7;
        }
        .contact-layout {
            display: grid;
            grid-template-columns: 3fr 2fr;
            gap: 3rem;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 1.5rem;
            align-items: stretch;
        }
        .contact-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 2rem;
            margin: 0;
            padding: 0;
        }
        .contact-image {
            width: 100%;
            height: 100%;
            border-radius: var(--radius);
            overflow: hidden;
            box-shadow: 0 15px 35px rgba(87, 121, 147, 0.15);
        }
        .contact-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        @media (max-width: 900px) {
            .contact-layout {
                grid-template-columns: 1fr;
            }
            .contact-image {
                height: 400px;
            }
        }
        .contact-card {
            background: var(--white);
            border-radius: var(--radius);
            padding: 3rem 2rem;
            box-shadow: 0 10px 30px rgba(87, 121, 147, 0.08);
            border: 1px solid rgba(87, 121, 147, 0.05);
            transition: var(--transition);
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
        }
        .contact-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 35px rgba(87, 121, 147, 0.15);
        }
        .contact-icon {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            background-color: var(--teal-light);
            color: var(--teal-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1.5rem;
            font-size: 2rem;
        }
        .contact-card h3 {
            font-size: 1.3rem;
            color: var(--text-main);
            margin-bottom: 0.5rem;
            font-weight: 700;
        }
        .contact-detail {
            font-size: 0.95rem;
            color: var(--text-light);
            margin-bottom: 2rem;
        }
        .contact-btn {
            background-color: #111827; /* Dark black button as in design image */
            color: var(--white);
            padding: 0.75rem 2rem;
            border-radius: 50px;
            font-weight: 600;
            font-size: 0.9rem;
            transition: var(--transition);
            display: inline-block;
            border: none;
            cursor: pointer;
        }
        .contact-btn:hover {
            background-color: var(--teal-primary);
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }
    </style>
</head>
<body>

    <!-- Navbar -->
    <nav class="navbar scrolled">
        <div class="container nav-container">
            <a href="index.php" class="logo">
                <img src="assets/logo.jpg" alt="Qais Studio Logo" style="height: 50px; display: block; border-radius: 8px;">
            </a>
            <ul class="nav-links">
                <li><a href="index.php#beranda">Beranda</a></li>
                <li><a href="index.php#portofolio">Portofolio</a></li>
                <li><a href="index.php#galeri">Galeri</a></li>
                <li><a href="index.php#harga">Layanan & Harga</a></li>
                <li><a href="kontak.php" style="color: var(--teal-primary);">Kontak</a></li>
                <?php if (isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true): ?>
                    <li><a href="index.php?action=logout" class="btn btn-outline" style="padding: 0.5rem 1.5rem;">Logout (<?php echo htmlspecialchars($_SESSION['username']); ?>)</a></li>
                <?php else: ?>
                    <li><a href="#" class="btn btn-primary" id="loginBtn" style="color: white; padding: 0.5rem 1.5rem;">Login</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </nav>

    <!-- Contact Content Section -->
    <section class="contact-section container">
        <div class="contact-header">
            <h1>Kontak Qais Photo Studio</h1>
            <p>Qais Photo Studio melayani jasa foto wisuda, keluarga, graduation, company profile, dan dokumentasi profesional. Hubungi kami untuk konsultasi gratis & fast response.</p>
        </div>
        
        <div class="contact-layout">
            <div class="contact-grid">
                <!-- WhatsApp Card -->
                <div class="contact-card">
                    <div class="contact-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" fill="currentColor" viewBox="0 0 16 16">
                            <path d="M13.601 2.326A7.85 7.85 0 0 0 7.994 0C3.627 0 .068 3.558.064 7.926c0 1.399.366 2.76 1.057 3.965L0 16l4.204-1.102a7.9 7.9 0 0 0 3.79.949h.004c4.368 0 7.927-3.558 7.93-7.93a7.9 7.9 0 0 0-2.327-5.592M8.004 14.532a6.6 6.6 0 0 1-3.364-.926l-.24-.144-2.5 1.04 1.06-2.435-.157-.251a6.6 6.6 0 0 1-1.005-3.547C2.812 4.195 5.18 1.87 8.005 1.87a5.8 5.8 0 0 1 4.095 1.701 5.8 5.8 0 0 1 1.702 4.099c-.002 3.493-2.33 5.814-5.798 5.814M11.608 9.5a16 16 0 0 0-.154-.077c-.176-.088-.292-.129-.362-.007-.07.122-.3.379-.37.45-.06.072-.121.08-.296-.008a3.5 3.5 0 0 1-1.1-1.22c-.165-.285-.05-.15.14-.35.08-.09.177-.2.23-.27.05-.07.03-.13-.01-.21-.04-.08-.362-.87-.497-1.197-.13-.31-.264-.268-.362-.273-.08-.004-.176-.005-.272-.005a.5.5 0 0 0-.376.177c-.13.15-.495.485-.495 1.185s.51 1.38.58 1.48c.07.1 1.006 1.54 2.435 2.15.34.14.606.23.812.29.34.11.65.1.896.06.27-.04.83-.34 1.01-.67.18-.33.18-.61.12-.67a.5.5 0 0 0-.272-.153"/>
                        </svg>
                    </div>
                    <h3>WhatsApp Studio Foto</h3>
                    <p class="contact-detail">+62 815-8697-6668</p>
                    <a href="https://api.whatsapp.com/send?phone=6281586976668&text=Halo%20Admin%20Qais%20Photo%20Studio,%20saya%20tertarik%20untuk%20konsultasi." target="_blank" class="contact-btn">Chat WhatsApp</a>
                </div>
                
                <!-- Email Card -->
                <div class="contact-card">
                    <div class="contact-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" fill="currentColor" viewBox="0 0 16 16">
                            <path d="M0 4a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2zm2-1a1 1 0 0 0-1 1v.217l7 4.2 7-4.2V4a1 1 0 0 0-1-1zm13 2.383-4.708 2.825L15 11.105zm-.034 6.876-5.64-3.471L8 9.583l-1.326-.795-5.64 3.47A1 1 0 0 0 2 13h12a1 1 0 0 0 .966-.741M1 11.105l4.708-2.897L1 5.383z"/>
                        </svg>
                    </div>
                    <h3>Email Resmi</h3>
                    <p class="contact-detail">info@qaisphotostudio.com</p>
                    <a href="mailto:info@qaisphotostudio.com" class="contact-btn">Kirim Email</a>
                </div>
                
                <!-- Instagram Card -->
                <div class="contact-card">
                    <div class="contact-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" fill="currentColor" viewBox="0 0 16 16">
                            <path d="M8 0C5.829 0 5.556.01 4.703.048 3.85.088 3.269.222 2.76.42a3.9 3.9 0 0 0-1.417.923A3.9 3.9 0 0 0 .42 2.76C.222 3.268.087 3.85.048 4.7.01 5.555 0 5.827 0 8.001c0 2.172.01 2.444.048 3.297.04.852.174 1.433.372 1.942.205.526.478.972.923 1.417.444.445.89.719 1.416.923.51.198 1.09.333 1.942.372C5.555 15.99 5.827 16 8 16s2.444-.01 3.298-.048c.851-.04 1.434-.174 1.943-.372a3.9 3.9 0 0 0 1.416-.923c.445-.445.718-.891.923-1.417.197-.509.332-1.09.372-1.942C15.99 10.445 16 10.173 16 8s-.01-2.445-.048-3.299c-.04-.851-.175-1.433-.372-1.941a3.9 3.9 0 0 0-.923-1.417A3.9 3.9 0 0 0 13.24.42c-.51-.198-1.092-.333-1.943-.372C10.443.01 10.172 0 7.999 0zm-.008 1.528c2.146 0 2.4.008 3.248.046.78.035 1.203.166 1.485.276.374.145.64.318.92.598.28.28.453.546.598.92.11.281.24.705.275 1.485.039.843.047 1.096.047 3.231s-.008 2.389-.047 3.232c-.035.78-.166 1.203-.275 1.485a2.5 2.5 0 0 1-.599.919c-.28.28-.546.453-.92.598-.28.11-.704.24-1.485.276-.843.038-1.096.047-3.232.047s-2.39-.009-3.233-.047c-.78-.036-1.203-.166-1.485-.276a2.5 2.5 0 0 1-.92-.598 2.5 2.5 0 0 1-.6-.92c-.109-.281-.24-.705-.275-1.485-.038-.843-.046-1.096-.046-3.233s.008-2.388.046-3.231c.036-.78.166-1.204.276-1.486.145-.373.319-.64.599-.92.28-.28.546-.453.92-.598.282-.11.705-.24 1.485-.276.738-.034 1.024-.044 2.515-.045zm4.988 1.328a.96.96 0 1 0 0 1.92.96.96 0 0 0 0-1.92m-4.27 1.122a4.109 4.109 0 1 0 0 8.217 4.109 4.109 0 0 0 0-8.217m0 1.441a2.667 2.667 0 1 1 0 5.334 2.667 2.667 0 0 1 0-5.334"/>
                        </svg>
                    </div>
                    <h3>Instagram Studio</h3>
                    <p class="contact-detail">@qais_photostudio</p>
                    <a href="https://www.instagram.com/qais_photostudio/" target="_blank" class="contact-btn">Lihat Portfolio</a>
                </div>
                
                <!-- TikTok Card -->
                <div class="contact-card">
                    <div class="contact-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" fill="currentColor" viewBox="0 0 16 16">
                            <path d="M9 0h1.98c.144.715.54 1.617 1.235 2.512C12.895 3.389 13.797 4 15 4v2c-1.753 0-3.07-.814-4-1.829V11a5 5 0 1 1-5-5v2a3 3 0 1 0 3 3z"/>
                        </svg>
                    </div>
                    <h3>TikTok Qais Photo</h3>
                    <p class="contact-detail">@qais_studio</p>
                    <a href="https://www.tiktok.com/@qais_studio" target="_blank" class="contact-btn">Lihat Video</a>
                </div>
            </div>
            
            <div class="contact-image">
                <img src="assets/fotografer.jpg" alt="Fotografer Qais Studio">
            </div>
        </div>
    </section>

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
                    <li><a href="index.php#beranda">Home</a></li>
                    <li><a href="index.php#harga">Paket Foto</a></li>
                    <li><a href="index.php#galeri">Galeri</a></li>
                    <li><a href="index.php#harga">Booking</a></li>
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

    <!-- Floating Chat Widget -->
    <div id="chatWidget" class="chat-widget">
        <button id="chatToggleBtn" class="chat-toggle-btn" aria-label="Buka Chat">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" width="28" height="28">
                <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 8.25h9m-9 3H12m-9.75 1.51c0 1.6 1.123 2.994 2.707 3.227 1.129.166 2.27.293 3.423.379.35.026.67.21.865.501L12 21l2.755-4.133a1.14 1.14 0 0 1 .865-.501 48.172 48.172 0 0 0 3.423-.379c1.584-.233 2.707-1.626 2.707-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0 0 12 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v5.77Z" />
            </svg>
            <span class="chat-badge" id="chatBadge" style="display: none;">0</span>
        </button>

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

    <!-- Login Modal -->
    <div id="loginModal" class="modal">
        <div class="modal-content">
            <span class="close-btn" id="closeModalBtn">&times;</span>
            <div class="modal-header">
                <h2>Login ke Qais Studio</h2>
                <p>Silakan masuk atau daftar terlebih dahulu di halaman utama untuk mulai menggunakan fitur chat.</p>
            </div>
            <div class="modal-footer" style="margin-top: 0.5rem;">
                <a href="index.php" class="btn btn-primary btn-block" style="color: white; padding: 0.75rem;">Kembali ke Beranda & Login</a>
            </div>
        </div>
    </div>

    <script src="js/script.js"></script>
</body>
</html>
