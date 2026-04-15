<?php
session_start();
// Mengimpor koneksi database dari file koneksi.php
require_once 'koneksi.php';

// Jika sesi user_id dan user_role sudah ada (user sudah login), arahkan berdasarkan peran masing-masing
    if (!empty($_SESSION['user_id']) && !empty($_SESSION['user_role'])) {
    if ($_SESSION['user_role'] === 'admin') {
        header('Location: admin/admin.php');
        exit;
    }
    header('Location: siswa/siswa_dashboard.php');
    exit;
}

$errors = '';
// Mengecek apakah form sudah di-submit dengan metode POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    // Validasi apabila username atau password kosong
    if ($username === '' || $password === '') {
        $errors = 'Masukkan username dan password.';
    } else {
        try {
            $pdo = getPDO();

            // Cek terlebih dahulu di tabel admin
            $stmt = $pdo->prepare('SELECT id_admin, nama_admin, username, password FROM admin WHERE username = :username LIMIT 1');
            $stmt->execute([':username' => $username]);
            $admin = $stmt->fetch();

            if ($admin) {
                $stored = $admin['password'];
                // Verifikasi password (mendukung password_hash maupun plain text sebagai fallback)
                $ok = (password_verify($password, $stored) || $password === $stored);
                if ($ok) {
                    // Menyimpan data admin ke dalam session
                    $_SESSION['user_id']   = $admin['id_admin'];
                    $_SESSION['username']  = $admin['username'];
                    $_SESSION['user_role'] = 'admin';
                    session_regenerate_id(true); // Menghindari session fixation
                    
                    // Redirect ke dashboard admin
                    header('Location: admin/admin.php');
                    exit;
                }
            }

            // Jika tidak ditemukan di tabel admin, lanjutkan cek ke tabel siswa
            // Jika username isinya hanya angka, asumsikan itu adalah NIS
            if (ctype_digit($username)) {
                $stmt = $pdo->prepare('SELECT nis, nama_Siswa, password FROM siswa WHERE nis = :username LIMIT 1');
            } else {
                $stmt = $pdo->prepare('SELECT nis, nama_Siswa, password FROM siswa WHERE nama_Siswa = :username LIMIT 1');
            }
            $stmt->execute([':username' => $username]);
            $siswa = $stmt->fetch();

            if ($siswa) {
                $stored = $siswa['password'];
                // Verifikasi password (mendukung password_hash maupun plain text sebagai fallback)
                $ok = (password_verify($password, $stored) || $password === $stored);
                if ($ok) {
                    // Menyimpan data siswa ke dalam session
                    $_SESSION['user_id']   = $siswa['nis'];
                    $_SESSION['username']  = $siswa['nama_Siswa'];
                    $_SESSION['user_role'] = 'siswa';
                    session_regenerate_id(true); // Menghindari session fixation
                    
                    // Redirect ke dashboard siswa
                    header('Location: siswa/siswa_dashboard.php');
                    exit;
                }
            }

            $errors = 'Username atau password salah.';
        } catch (Exception $e) {
            error_log('Login error: ' . $e->getMessage());
            $errors = 'Terjadi kesalahan. Coba lagi nanti.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk - Aplikasi Pengaduan</title>
    <link rel="stylesheet" href="asset/css/style.css?v=<?php echo time(); ?>">
    <!-- SweetAlert2 CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
</head>
<body class="login-body">
    <div class="login-card">
        <h2 class="login-title">Masuk ke Dashboard</h2>
        <div class="login-subtitle">
            Silakan login untuk melanjutkan
        </div>

        <form method="post" action="login.php">
            <div class="login-field">
                <label class="login-label" for="username">Username / NIS</label>
                <input class="login-input" type="text" id="username" name="username"
                       placeholder="Masukkan NIS atau username" required autofocus>
            </div>
            <div class="login-field">
                <label class="login-label" for="password">Password</label>
                <input class="login-input" type="password" id="password" name="password"
                       placeholder="••••••••" required>
            </div>
            <div>
                <button class="login-btn" type="submit">Masuk Sekarang</button>
            </div>

            <div class="login-footer">
                <span class="login-footer-text">Hubungi admin untuk mendapatkan akun.</span>
                <br><br>
                <a href="index.php" class="login-footer-link">&larr; Kembali ke Beranda</a>
            </div>
        </form>
    </div>

    <!-- SweetAlert2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        // Notifikasi error validasi login
        <?php if ($errors): ?>
        Swal.fire({
            toast: true,
            position: 'top-end',
            icon: 'error',
            title: '<?php echo addslashes($errors); ?>',
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true
        });
        <?php endif; ?>
    });
    </script>
</body>
</html>