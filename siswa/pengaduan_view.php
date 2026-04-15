<?php
session_start();
require_once __DIR__ . '/../koneksi.php';

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: siswa_dashboard.php');
    exit;
}

$pdo = getPDO();
// ambil aspirasi
$stmt = $pdo->prepare('SELECT a.*, k.nama_kategori, s.nama_Siswa FROM aspirasi a LEFT JOIN kategori k ON a.id_kategori = k.id_kategori LEFT JOIN siswa s ON a.nis = s.nis WHERE a.id_aspirasi = :id LIMIT 1');
$stmt->execute([':id' => $id]);
$asp = $stmt->fetch();
if (!$asp) {
    header('Location: siswa_dashboard.php');
    exit;
}

// cek akses: jika siswa, pastikan milik mereka
if (!empty($_SESSION['user_role']) && $_SESSION['user_role'] === 'siswa') {
    if ((string) $_SESSION['user_id'] !== (string) $asp['nis']) {
        header('Location: siswa_dashboard.php');
        exit;
    }
}

// ambil tanggapan
$feedbacks = [];
try {
    $stmt = $pdo->prepare('SELECT u.id_umpan_balik, u.`Tanggal_ tanggapan` AS tanggal, u.tanggapan, a.nama_admin FROM umpan_balik u LEFT JOIN admin a ON u.id_admin = a.id_admin WHERE u.id_aspirasi = :id ORDER BY u.`id_umpan_balik` DESC');
    $stmt->execute([':id' => $id]);
    $feedbacks = $stmt->fetchAll();
} catch (Exception $e) {
}
?>
<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Detail Pengaduan</title>
    <link rel="stylesheet" href="../asset/css/style.css">
</head>

<body>
    <div class="dash-layout">
        <?php include __DIR__ . '/siswa_sidebar.php'; ?>

        <div class="dash-content">
            <div class="dash-container">
                <a href="siswa_dashboard.php" class="dash-btn dash-btn-secondary"
                    style="margin-bottom:16px; display:inline-block;">&larr; Kembali</a>

                <div class="dash-card">
                    <h3>Detail Pengaduan #<?php echo $asp['id_aspirasi']; ?></h3>
                    <p class="text-small">Tanggal: <?php echo htmlspecialchars($asp['tanggal_aspirasi']); ?></p>
                    <p><strong>Pelapor:</strong> <?php echo htmlspecialchars($asp['nama_Siswa'] ?? '-'); ?> (NIS:
                        <?php echo htmlspecialchars($asp['nis']); ?>)</p>
                    <p><strong>Kategori:</strong> <?php echo htmlspecialchars($asp['nama_kategori'] ?? '-'); ?></p>
                    <p><strong>Lokasi:</strong> <?php echo htmlspecialchars($asp['lokasi']); ?></p>
                    <p><strong>Keterangan:</strong><br><?php echo nl2br(htmlspecialchars($asp['keterangan'])); ?></p>
                    <p><strong>Status:</strong> <span
                            class="dash-badge <?php echo ($asp['status'] === 'selesai') ? 'dash-badge-success' : (($asp['status'] === 'baru') ? 'dash-badge-warn' : 'dash-badge-neutral'); ?>"><?php echo htmlspecialchars(ucfirst($asp['status'])); ?></span>
                    </p>
                </div>

                <div class="dash-card">
                    <h4>Tanggapan</h4>
                    <?php if (empty($feedbacks)): ?>
                        <p class="text-small">Belum ada tanggapan.</p>
                    <?php else: ?>
                        <ul style="list-style:none; padding:0;">
                            <?php foreach ($feedbacks as $f): ?>
                                <li
                                    style="background:#f8fafc; padding:12px; border-radius:8px; margin-bottom:10px; border:1px solid #e2e8f0;">
                                    <strong><?php echo htmlspecialchars($f['nama_admin'] ?? 'Admin'); ?></strong> <span
                                        class="text-small">(<?php echo $f['tanggal']; ?>)</span>
                                    <div style="margin-top:4px;"><?php echo htmlspecialchars($f['tanggapan']); ?></div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>

</html>