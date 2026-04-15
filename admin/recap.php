<?php
session_start();
require_once __DIR__ . '/../koneksi.php';

if (empty($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'admin') {
    header('Location: login.php');
    exit;
}

$pdo = getPDO();

// Ambil nama admin yang sedang login
$stmtAdmin = $pdo->prepare("SELECT nama_admin FROM admin WHERE id_admin = :id");
$stmtAdmin->execute([':id' => $_SESSION['user_id']]);
$adminData  = $stmtAdmin->fetch();
$nama_admin = htmlspecialchars($adminData['nama_admin'] ?? ($_SESSION['username'] ?? 'Admin'));
$id_admin = $_SESSION['user_id'];

// Filter bulan & tahun
$selectedYear  = (int) ($_GET['year']  ?? date('Y'));
$selectedMonth = (int) ($_GET['month'] ?? date('n'));

// Validasi bulan (1-12)
if ($selectedMonth < 1 || $selectedMonth > 12) {
    $selectedMonth = date('n');
}

// Daftar tahun tersedia
$yearsStmt = $pdo->query("SELECT DISTINCT YEAR(tanggal_aspirasi) AS y FROM aspirasi ORDER BY y DESC");
$availableYears = $yearsStmt->fetchAll(PDO::FETCH_COLUMN);
if (empty($availableYears)) {
    $availableYears = [date('Y')];
}
if (!in_array($selectedYear, $availableYears)) {
    $availableYears[] = $selectedYear;
}
rsort($availableYears);

$bulanIndo = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];

// ─── STAT GLOBAL ──────────────────────────────────────
$totalAll      = (int) $pdo->query("SELECT COUNT(*) FROM aspirasi")->fetchColumn();
$totalDiajukan = (int) $pdo->query("SELECT COUNT(*) FROM aspirasi WHERE status='diajukan'")->fetchColumn();
$totalProses   = (int) $pdo->query("SELECT COUNT(*) FROM aspirasi WHERE status='pengerjaan'")->fetchColumn();
$totalSelesai  = (int) $pdo->query("SELECT COUNT(*) FROM aspirasi WHERE status='selesai'")->fetchColumn();

// Persentase penyelesaian
$pctSelesai = $totalAll > 0 ? round($totalSelesai / $totalAll * 100) : 0;

// ─── STAT BULAN INI (filter) ──────────────────────────
$monthParams = [':y' => $selectedYear, ':m' => $selectedMonth];
$monthWhere  = "WHERE YEAR(a.tanggal_aspirasi)=:y AND MONTH(a.tanggal_aspirasi)=:m";

$stmtMBaru = $pdo->prepare("SELECT COUNT(*) FROM aspirasi a $monthWhere");
$stmtMBaru->execute($monthParams);
$mBaru = (int) $stmtMBaru->fetchColumn();

$stmtMSelesai = $pdo->prepare("SELECT COUNT(*) FROM aspirasi a $monthWhere AND a.status='selesai'");
$stmtMSelesai->execute($monthParams);
$mSelesai = (int) $stmtMSelesai->fetchColumn();

$stmtMProses = $pdo->prepare("SELECT COUNT(*) FROM aspirasi a $monthWhere AND a.status='pengerjaan'");
$stmtMProses->execute($monthParams);
$mProses = (int) $stmtMProses->fetchColumn();

// ─── KINERJA INDIVIDU ADMIN (yang login) ─────────────
// Perbaikan: Gunakan backtick untuk kolom dengan spasi
$stmtMyTanggapan = $pdo->prepare("
    SELECT COUNT(*) AS total_tanggapan,
           COUNT(DISTINCT id_aspirasi) AS laporan_ditangani
    FROM umpan_balik
    WHERE id_admin = :id_admin
        AND YEAR(`Tanggal_ tanggapan`) = :y
        AND MONTH(`Tanggal_ tanggapan`) = :m
");
$stmtMyTanggapan->execute([
    ':id_admin' => $id_admin,
    ':y' => $selectedYear,
    ':m' => $selectedMonth
]);
$myPerformance = $stmtMyTanggapan->fetch();
if (!$myPerformance) {
    $myPerformance = ['total_tanggapan' => 0, 'laporan_ditangani' => 0];
}

// Total laporan yang sudah selesai ditangani oleh admin ini
// Perbaikan: Gunakan MAX(tanggal_tanggapan) untuk akurasi
$stmtMySelesai = $pdo->prepare("
    SELECT COUNT(*) AS total_selesai
    FROM aspirasi a
    WHERE a.status = 'selesai'
    AND EXISTS (
        SELECT 1 FROM umpan_balik u 
        WHERE u.id_aspirasi = a.id_aspirasi 
        AND u.id_admin = :id_admin
    )
    AND YEAR(a.tanggal_aspirasi) = :y
    AND MONTH(a.tanggal_aspirasi) = :m
");
$stmtMySelesai->execute([
    ':id_admin' => $id_admin,
    ':y' => $selectedYear,
    ':m' => $selectedMonth
]);
$myCompleted = (int) $stmtMySelesai->fetchColumn();

// ─── GRAFIK TREN 12 BULAN (tahun terpilih) ───────────
$months12 = array_fill(1, 12, 0);
$stmtTren = $pdo->prepare("
    SELECT MONTH(tanggal_aspirasi) AS m, COUNT(*) AS c
    FROM aspirasi
    WHERE YEAR(tanggal_aspirasi)=:y
    GROUP BY MONTH(tanggal_aspirasi)
");
$stmtTren->execute([':y' => $selectedYear]);
while ($row = $stmtTren->fetch()) {
    $months12[(int)$row['m']] = (int)$row['c'];
}

// Data selesai per bulan
$monthsSelesai12 = array_fill(1, 12, 0);
$stmtTrenS = $pdo->prepare("
    SELECT MONTH(tanggal_aspirasi) AS m, COUNT(*) AS c
    FROM aspirasi
    WHERE YEAR(tanggal_aspirasi)=:y AND status='selesai'
    GROUP BY MONTH(tanggal_aspirasi)
");
$stmtTrenS->execute([':y' => $selectedYear]);
while ($row = $stmtTrenS->fetch()) {
    $monthsSelesai12[(int)$row['m']] = (int)$row['c'];
}

// ─── 10 LAPORAN TERBARU BULAN INI ─────────────────────
$stmtRecent = $pdo->prepare("
    SELECT a.id_aspirasi, a.tanggal_aspirasi, a.lokasi, a.status,
           k.nama_kategori, s.nama_Siswa
    FROM aspirasi a
    LEFT JOIN kategori k ON a.id_kategori = k.id_kategori
    LEFT JOIN siswa s ON a.nis = s.nis
    WHERE YEAR(a.tanggal_aspirasi)=:y AND MONTH(a.tanggal_aspirasi)=:m
    ORDER BY a.tanggal_aspirasi DESC
    LIMIT 10
");
$stmtRecent->execute($monthParams);
$recentRows = $stmtRecent->fetchAll();

function badgeClass($status) {
    switch ($status) {
        case 'diajukan':   return 'dash-badge-warn';
        case 'pengerjaan': return 'dash-badge-info';
        case 'selesai':    return 'dash-badge-success';
        default:           return 'dash-badge-neutral';
    }
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Rekap Kinerja Individu – Admin</title>
    <link rel="stylesheet" href="../asset/css/style.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <style>
        .recap-grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
            margin-bottom: 24px;
        }
        .progress-bar-wrap {
            background: #e2e8f0;
            border-radius: 999px;
            height: 8px;
            margin-top: 8px;
            overflow: hidden;
        }
        .progress-bar-fill {
            height: 100%;
            border-radius: 999px;
            transition: width 0.6s ease;
        }
        .stat-circle {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            font-weight: 800;
            margin: 0 auto 12px;
        }
        .filter-bar-recap {
            display: flex;
            gap: 12px;
            align-items: flex-end;
            flex-wrap: wrap;
            margin-bottom: 0;
        }
        .filter-bar-recap .fg {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }
        .filter-bar-recap label {
            font-size: 0.75rem;
            color: #64748b;
            font-weight: 600;
        }
        .filter-bar-recap select {
            padding: 8px 12px;
            border: 1.5px solid #e2e8f0;
            border-radius: 8px;
            font-size: 0.875rem;
            background: #fff;
            cursor: pointer;
        }
        .metric-card {
            background: #f8fafc;
            border-radius: 16px;
            padding: 20px;
            text-align: center;
            border: 1px solid #e2e8f0;
        }
        .metric-value {
            font-size: 2.5rem;
            font-weight: 800;
            color: #1e293b;
        }
        .metric-label {
            font-size: 0.75rem;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-top: 8px;
        }
        .dash-badge-info {
            background: #dbeafe;
            color: #2563eb;
        }
        @media (max-width: 900px) {
            .recap-grid-2 { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
<div class="dash-layout">
    <?php include __DIR__ . '/admin_sidebar.php'; ?>

    <div class="dash-content">
        <header class="dash-topbar">
            <div style="font-weight:700">Halo, <?php echo $nama_admin; ?></div>
        </header>

        <div class="dash-container">

            <!-- Header + Filter -->
            <div class="dash-card" style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:16px;">
                <div class="dash-header-title">
                    <h2>Rekap Kinerja Individu</h2>
                    <p>Statistik kinerja Anda dalam menangani pengaduan</p>
                </div>
                <form method="GET" class="filter-bar-recap">
                    <div class="fg">
                        <label>Bulan</label>
                        <select name="month" onchange="this.form.submit()">
                            <?php for ($i = 1; $i <= 12; $i++): ?>
                                <option value="<?php echo $i; ?>" <?php echo $selectedMonth === $i ? 'selected' : ''; ?>>
                                    <?php echo $bulanIndo[$i]; ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="fg">
                        <label>Tahun</label>
                        <select name="year" onchange="this.form.submit()">
                            <?php foreach ($availableYears as $y): ?>
                                <option value="<?php echo $y; ?>" <?php echo $selectedYear === $y ? 'selected' : ''; ?>>
                                    <?php echo $y; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </form>
            </div>

            <!-- ── Stat Global ── -->
            <div style="margin-bottom:6px; font-size:0.78rem; color:#94a3b8; text-transform:uppercase; letter-spacing:0.06em; font-weight:700;">
                Statistik Keseluruhan Sistem
            </div>
            <div class="dash-grid" style="margin-bottom:28px;">
                <div class="dash-stat-widget">
                    <div class="text-small" style="color:#94a3b8;font-size:0.75rem;text-transform:uppercase;letter-spacing:.05em;">Total Pengaduan</div>
                    <div style="font-size:2.2rem;font-weight:800;color:#1e293b;margin-top:8px;"><?php echo $totalAll; ?></div>
                    <div style="font-size:0.8rem;color:#94a3b8;margin-top:4px;">Sepanjang waktu</div>
                </div>
                <div class="dash-stat-widget">
                    <div class="text-small" style="color:#94a3b8;font-size:0.75rem;text-transform:uppercase;letter-spacing:.05em;">Menunggu</div>
                    <div style="font-size:2.2rem;font-weight:800;color:#f59e0b;margin-top:8px;"><?php echo $totalDiajukan; ?></div>
                    <div style="font-size:0.8rem;color:#94a3b8;margin-top:4px;">Belum ditangani</div>
                </div>
                <div class="dash-stat-widget">
                    <div class="text-small" style="color:#94a3b8;font-size:0.75rem;text-transform:uppercase;letter-spacing:.05em;">Dikerjakan</div>
                    <div style="font-size:2.2rem;font-weight:800;color:#3b82f6;margin-top:8px;"><?php echo $totalProses; ?></div>
                    <div style="font-size:0.8rem;color:#94a3b8;margin-top:4px;">Sedang diproses</div>
                </div>
                <div class="dash-stat-widget">
                    <div class="text-small" style="color:#94a3b8;font-size:0.75rem;text-transform:uppercase;letter-spacing:.05em;">Selesai</div>
                    <div style="font-size:2.2rem;font-weight:800;color:#10b981;margin-top:8px;"><?php echo $totalSelesai; ?></div>
                    <div style="font-size:0.8rem;color:#10b981;margin-top:4px;">
                        <div class="progress-bar-wrap" style="background:#d1fae5;">
                            <div class="progress-bar-fill" style="width:<?php echo $pctSelesai; ?>%;background:#10b981;"></div>
                        </div>
                        <?php echo $pctSelesai; ?>% dari total
                    </div>
                </div>
            </div>

            <!-- ── Stat Bulan Ini ── -->
            <div style="margin-bottom:6px; font-size:0.78rem; color:#94a3b8; text-transform:uppercase; letter-spacing:0.06em; font-weight:700;">
                Bulan <?php echo $bulanIndo[$selectedMonth] . ' ' . $selectedYear; ?>
            </div>
            <div class="dash-grid" style="margin-bottom:28px;">
                <div class="dash-stat-widget" style="text-align:center;">
                    <div class="stat-circle" style="background:#fef3c7;color:#d97706;"><?php echo $mBaru; ?></div>
                    <div style="font-weight:700;color:#1e293b;">Pengaduan Masuk</div>
                    <div class="text-small" style="color:#94a3b8;margin-top:4px;">Diterima bulan ini</div>
                </div>
                <div class="dash-stat-widget" style="text-align:center;">
                    <div class="stat-circle" style="background:#dbeafe;color:#2563eb;"><?php echo $mProses; ?></div>
                    <div style="font-weight:700;color:#1e293b;">Sedang Dikerjakan</div>
                    <div class="text-small" style="color:#94a3b8;margin-top:4px;">Masih dalam proses</div>
                </div>
                <div class="dash-stat-widget" style="text-align:center;">
                    <div class="stat-circle" style="background:#d1fae5;color:#059669;"><?php echo $mSelesai; ?></div>
                    <div style="font-weight:700;color:#1e293b;">Berhasil Diselesaikan</div>
                    <div class="text-small" style="color:#94a3b8;margin-top:4px;">Selesai bulan ini</div>
                </div>
            </div>

            <!-- ── Kinerja Individu Admin ── -->
            <div class="dash-card" style="margin-bottom:24px;">
                <h3 style="margin:0 0 20px;font-size:1.05rem;">
                    Kinerja Anda — <?php echo $bulanIndo[$selectedMonth] . ' ' . $selectedYear; ?>
                </h3>
                <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px;">
                    <div class="metric-card">
                        <div class="metric-value"><?php echo (int)$myPerformance['total_tanggapan']; ?></div>
                        <div class="metric-label">Total Tanggapan</div>
                    </div>
                    <div class="metric-card">
                        <div class="metric-value"><?php echo (int)$myPerformance['laporan_ditangani']; ?></div>
                        <div class="metric-label">Laporan Ditangani</div>
                    </div>
                    <div class="metric-card">
                        <div class="metric-value"><?php echo $myCompleted; ?></div>
                        <div class="metric-label">Laporan Selesai</div>
                    </div>
                </div>
            </div>

            <!-- ── Grafik Tren ── -->
            <div class="dash-card" style="margin-bottom:24px;">
                <h3 style="margin:0 0 20px;font-size:1.05rem;">Tren Pengaduan <?php echo $selectedYear; ?></h3>
                <div style="height:300px;position:relative;">
                    <canvas id="trenChart"></canvas>
                </div>
            </div>

            <!-- ── 10 Laporan Terbaru ── -->
            <div class="dash-card" style="padding:0;overflow:hidden;">
                <div style="padding:20px 24px 16px;border-bottom:1px solid #e2e8f0;">
                    <h3 style="margin:0;font-size:1.05rem;">10 Laporan Terbaru — <?php echo $bulanIndo[$selectedMonth] . ' ' . $selectedYear; ?></h3>
                </div>
                <?php if (empty($recentRows)): ?>
                    <p class="text-small" style="color:#94a3b8;font-style:italic;text-align:center;padding:32px;">
                        Tidak ada laporan di bulan ini.
                    </p>
                <?php else: ?>
                <div class="table-responsive">
                <table class="dash-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Nama Siswa</th>
                            <th>Kategori</th>
                            <th>Lokasi</th>
                            <th>Tanggal</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentRows as $i => $r): ?>
                        <tr>
                            <td class="text-small" style="color:#94a3b8;"><?php echo $i + 1; ?></td>
                            <td style="font-weight:600;"><?php echo htmlspecialchars($r['nama_Siswa'] ?? '—'); ?></td>
                            <td><?php echo htmlspecialchars($r['nama_kategori'] ?? '—'); ?></td>
                            <td class="text-small" style="color:#64748b;"><?php echo htmlspecialchars($r['lokasi'] ?? '-'); ?></td>
                            <td class="text-small"><?php echo htmlspecialchars($r['tanggal_aspirasi']); ?></td>
                            <td>
                                <span class="dash-badge <?php echo badgeClass($r['status']); ?>">
                                    <?php echo ucfirst($r['status']); ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                </div>
                <?php endif; ?>
            </div>

        </div><!-- /dash-container -->
    </div><!-- /dash-content -->
</div><!-- /dash-layout -->

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const ctx = document.getElementById('trenChart');
    if (ctx) {
        new Chart(ctx.getContext('2d'), {
            type: 'bar',
            data: {
                labels: ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'],
                datasets: [
                    {
                        label: 'Total Masuk',
                        data: [<?php echo implode(',', array_values($months12)); ?>],
                        backgroundColor: 'rgba(79,70,229,0.15)',
                        borderColor: '#4f46e5',
                        borderWidth: 2,
                        borderRadius: 6,
                        type: 'bar'
                    },
                    {
                        label: 'Selesai',
                        data: [<?php echo implode(',', array_values($monthsSelesai12)); ?>],
                        backgroundColor: 'rgba(16,185,129,0.15)',
                        borderColor: '#10b981',
                        borderWidth: 2,
                        borderRadius: 6,
                        type: 'bar'
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'top', labels: { usePointStyle: true, padding: 16 } }
                },
                scales: {
                    y: { beginAtZero: true, ticks: { stepSize: 1 } }
                }
            }
        });
    }
});
</script>
</body>
</html>