<?php
session_start();
require_once __DIR__ . '/../koneksi.php';

// Pengendali aksi keluar (logout)
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    // Hapus semua data session
    $_SESSION = [];
    // Hapus cookie session di browser jika ada
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params['path'], $params['domain'],
            $params['secure'], $params['httponly']
        );
    }
    // Hancurkan session
    session_destroy();
    header('Location: login.php');
    exit;
}
// Pastikan user sudah login dan berperan sebagai admin
if (empty($_SESSION['user_id']) || empty($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$username = htmlspecialchars($_SESSION['username'] ?? 'Admin');

// Menangani aksi admin (misal menandai laporan sebagai selesai)
if (isset($_GET['action']) && $_GET['action'] === 'mark' && !empty($_GET['id'])) {
    $id = (int) $_GET['id'];
    try {
        $pdo = getPDO();
        $stmt = $pdo->prepare('UPDATE aspirasi SET status = :status WHERE id_aspirasi = :id');
        $stmt->execute([':status' => 'selesai', ':id' => $id]);
    } catch (Exception $e) {
        error_log('Mark report error: ' . $e->getMessage());
    }
    header('Location: admin.php');
    exit;
}

// Ambil daftar pengaduan
try {
    $pdo = getPDO();
    $sql = "SELECT a.id_aspirasi, a.tanggal_aspirasi, a.lokasi, a.keterangan, a.status, k.nama_kategori, s.nama_Siswa
            FROM aspirasi a
            LEFT JOIN kategori k ON a.id_kategori = k.id_kategori
            LEFT JOIN siswa s ON a.nis = s.nis
            ORDER BY a.tanggal_aspirasi DESC";
    $stmt = $pdo->query($sql);
    $reports = $stmt->fetchAll();
} catch (Exception $e) {
    $reports = [];
    error_log('Fetch reports error: ' . $e->getMessage());
}


try {
    // Penghitungan total berbagai status
    $totalA = $pdo->query('SELECT COUNT(*) FROM aspirasi')->fetchColumn();
    $totalSelesai = $pdo->query("SELECT COUNT(*) FROM aspirasi WHERE status = 'selesai'")->fetchColumn();
    $totalBaru = $pdo->query("SELECT COUNT(*) FROM aspirasi WHERE status = 'diajukan'")->fetchColumn();   // status 'diajukan' = laporan baru masuk
    $totalPengerjaan = $pdo->query("SELECT COUNT(*) FROM aspirasi WHERE status = 'pengerjaan'")->fetchColumn();
    $totalSiswa = $pdo->query('SELECT COUNT(*) FROM siswa')->fetchColumn();

    // Data grafik bulanan untuk tahun berjalan
    $months = array_fill(1,12,0);
    $yrStmt = $pdo->prepare('SELECT MONTH(tanggal_aspirasi) AS m, COUNT(*) AS c FROM aspirasi WHERE YEAR(tanggal_aspirasi)=YEAR(CURDATE()) GROUP BY MONTH(tanggal_aspirasi)');
    $yrStmt->execute();
    while ($row = $yrStmt->fetch()) {
        $m = (int) $row['m'];
        $months[$m] = (int) $row['c'];
    }

    // Data Rekap (Aktivitas Tanggapan Admin Secara Pribadi di Bulan Ini)
    $recapStmt = $pdo->prepare('
        SELECT a.nama_admin, COUNT(u.id_umpan_balik) as total_tanggapan
        FROM admin a
        LEFT JOIN umpan_balik u ON a.id_admin = u.id_admin 
             AND MONTH(u.`Tanggal_ tanggapan`) = MONTH(CURDATE()) 
             AND YEAR(u.`Tanggal_ tanggapan`) = YEAR(CURDATE())
        WHERE a.id_admin = :id_admin
        GROUP BY a.id_admin, a.nama_admin
    ');
    $recapStmt->execute([':id_admin' => $_SESSION['user_id']]);
    $recapAdminPribadi = $recapStmt->fetch();
} catch (Exception $e) {
    $totalA = $totalSelesai = $totalBaru = $totalPengerjaan = $totalSiswa = 0;
    $months = array_fill(1,12,0);
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <link rel="stylesheet" href="../asset/css/style.css?v=<?php echo time(); ?>">
    <title>Beranda Admin - Aplikasi Pengaduan</title>
</head>
<body>
    <div class="dash-layout">
        <?php include __DIR__ . '/admin_sidebar.php'; ?>

        <div class="dash-content">
<?php
// Ambil nama admin dari database
$pdo = getPDO();
$stmtAdmin = $pdo->prepare("SELECT nama_admin FROM admin WHERE id_admin = :id");
$stmtAdmin->execute([':id' => $_SESSION['user_id']]);
$adminData = $stmtAdmin->fetch();
$nama_admin = htmlspecialchars($adminData['nama_admin'] ?? $username);
?>
            <header class="dash-topbar">
                <div style="font-weight:700">Halo, <?php echo $nama_admin; ?></div>
            </header>
            <main class="dash-container">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px">
            <div>
                <h1 style="margin:0;font-size:1.6rem">Beranda Admin</h1>
                <div class="text-small">Ringkasan pengaduan & statistik</div>
            </div>
            <div style="display:flex;align-items:center;gap:12px">
                <div style="text-align:right">
                    <div style="font-weight:700"><?php echo $username; ?></div>
                    <div class="text-small">Administrator</div>
                </div>
                <div style="width:48px;height:48px;border-radius:50%;background:#e2e8f0;display:flex;align-items:center;justify-content:center;font-weight:bold;color:#475569;">A</div>
            </div>
        </div>

        <div class="dash-grid" style="margin-bottom:24px">
            <div class="dash-stat-widget">
                <div class="text-small" style="color:#94a3b8; font-size:0.78rem; text-transform:uppercase; letter-spacing:0.05em;">Pengaduan Baru</div>
                <div style="font-size:2rem;font-weight:800;margin-top:8px;color:#f59e0b"><?php echo (int)$totalBaru; ?></div>
                <div style="font-size:0.8rem;color:#94a3b8;margin-top:4px;">Menunggu ditangani</div>
            </div>
            <div class="dash-stat-widget">
                <div class="text-small" style="color:#94a3b8; font-size:0.78rem; text-transform:uppercase; letter-spacing:0.05em;">Sedang Dikerjakan</div>
                <div style="font-size:2rem;font-weight:800;margin-top:8px;color:#3b82f6"><?php echo (int)$totalPengerjaan; ?></div>
                <div style="font-size:0.8rem;color:#94a3b8;margin-top:4px;">Dalam proses penanganan</div>
            </div>
            <div class="dash-stat-widget">
                <div class="text-small" style="color:#94a3b8; font-size:0.78rem; text-transform:uppercase; letter-spacing:0.05em;">Selesai Ditangani</div>
                <div style="font-size:2rem;font-weight:800;margin-top:8px;color:#10b981"><?php echo (int)$totalSelesai; ?></div>
                <div style="font-size:0.8rem;color:#94a3b8;margin-top:4px;">Dari total <?php echo (int)$totalA; ?> pengaduan</div>
            </div>
            <div class="dash-stat-widget">
                <div class="text-small" style="color:#94a3b8; font-size:0.78rem; text-transform:uppercase; letter-spacing:0.05em;">Total Siswa</div>
                <div style="font-size:2rem;font-weight:800;margin-top:8px;color:#8b5cf6"><?php echo (int)$totalSiswa; ?></div>
                <div style="font-size:0.8rem;color:#94a3b8;margin-top:4px;">Pengguna terdaftar</div>
            </div>
        </div>

        <!-- Grafik Statistik Bulanan -->
        <div class="dash-card">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:20px;">
                <h3 style="margin:0;">Statistik Pengaduan Bulanan <?php echo date('Y'); ?></h3>
                <a href="recap.php" class="dash-btn dash-btn-secondary" style="font-size:0.85rem;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 20V10M12 20V4M6 20v-6"/></svg>
                    Lihat Rekap Lengkap
                </a>
            </div>
            <div style="height:320px;">
                <canvas id="reportsChart"></canvas>
            </div>
        </div>
            </main>
        </div>
    </div>
            <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
            <script>
                const ctx = document.getElementById('reportsChart');
                if (ctx) {
                    const data = {
                        labels: ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'],
                        datasets: [{
                            label: 'Pengaduan per Bulan',
                            data: [<?php echo implode(',', array_map('intval', $months)); ?>],
                            borderColor: '#2563eb',
                            backgroundColor: 'rgba(37,99,235,0.08)',
                            fill: true,
                            tension: 0.3,
                            pointRadius:4
                        }]
                    };
                    new Chart(ctx.getContext('2d'), { type: 'line', data: data, options: { responsive:true, maintainAspectRatio:false, scales:{ y: { beginAtZero:true, ticks:{stepSize:1} } } } });
                }
            </script>
</body>
</html>