<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SPSS - Platform Pengaduan Sarana Sekolah</title>
    <link rel="stylesheet" href="asset/css/style.css?v=<?php echo time(); ?>">
</head>

<body>
    <!-- Navbar -->
    <nav class="landing-nav">
        <div class="landing-container landing-nav-content">
            <div class="landing-logo">SMK NEGERI 1 CISARUA</div>
            <ul class="landing-menu">
                <!-- Navigasi ke halaman beranda, tentang, dan kontak -->
                <li><a href="#home" class="landing-link">Beranda</a></li>
                <li><a href="#about" class="landing-link">Tentang</a></li>
                <li><a href="#contact" class="landing-link">Kontak</a></li>
                <!-- Tombol Login di navbar menggunakan class landing-login-link -->
                <li><a href="login.php" class="landing-link landing-login-link">Login</a></li>
            </ul>
        </div>
    </nav>
    <!-- Akhir Navbar -->

    <!-- Hero Section -->
    <section class="landing-hero" id="home">
        <h1>Sistem Pengaduan Sarana Sekolah </h1>
        <p>Laporkan kerusakan sarana dan prasarana sekolah dengan mudah, cepat, dan transparan. Wujudkan lingkungan
            belajar yang nyaman bersama SPSS.</p>
        <div>
            <a href="login.php" class="landing-btn landing-btn-outline">Masuk Sekarang</a>
            
        </div>
    </section>

    <!-- Features Section -->

    <!-- About Section -->
    <section class="landing-about" id="about">
        <div class="landing-container">
            <h2 class="landing-section-title">Tentang Kami</h2>
            <div class="landing-about-content">
                <div class="landing-about-text">
                    <p><strong>Sistem Pengaduan SaranaSekolah</strong> adalah platform digital inovatif yang dirancang
                        khusus untuk lingkungan sekolah. Misi kami adalah jembatan komunikasi yang efektif antara siswa
                        dan pihak sekolah terkait sarana prasarana.</p>
                    <p>Kami percaya bahwa lingkungan belajar yang baik dimulai dari fasilitas yang terawat. Dengan SPSS,
                        setiap suara siswa didengar.</p>
                    <p>Bergabunglah bersama kami untuk menciptakan sekolah yang lebih baik, satu laporan pada satu
                        waktu.</p>
                </div>
                <!-- Gambar About ditarik dari css style.css melalui class landing-about-image -->
                <div class="landing-about-image">
                </div>
            </div>
        </div>
    </section>
    <!-- Akhir About Section -->

    <!-- Contact Section - Bagian untuk menampilkan informasi kontak -->
    <section class="landing-contact" id="contact">
        <div class="landing-container">
            <h2 class="landing-section-title landing-contact-title">Hubungi Kami</h2>
            <p class="landing-contact-subtitle">Punya pertanyaan atau butuh bantuan? Tim kami siap membantu
                Anda.</p>
            <div class="landing-contact-info">
                <div class="landing-contact-item">
                    <h3>📧 Email</h3>
                    <p>support@SMKN1CSR-sekolah.sch.id</p>
                </div>
                <div class="landing-contact-item">
                    <h3>📞 Telepon</h3>
                    <p>(021) 555-0123</p>
                </div>
                <div class="landing-contact-item">
                    <h3>📍 Lokasi</h3>
                    <p>Jl. Pendidikan No. 1, Cisarua</p>
                </div>
            </div>
            <!-- Tombol navigasi menuju halaman login dari section contact -->
            <a href="login.php" class="landing-btn landing-btn-white">Mulai Laporan
                Sekarang</a>
        </div>
    </section>
    <!-- Akhir Contact Section -->

    <!-- Footer -->
    <footer class="landing-footer">
        <p>&copy; <?php echo date('Y'); ?> SPSS. All rights reserved.</p>
    </footer>
</body>

</html>