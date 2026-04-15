<?php
session_start();
require_once __DIR__ . '/../koneksi.php';

// hanya admin
if (empty($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'admin') {
    header('Location: login.php');
    exit;
}

$pdo = getPDO();
$errors = '';
$id = (int) ($_GET['id'] ?? 0);

// tambah tanggapan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['tanggapan']) && $id>0) {
    $t = trim($_POST['tanggapan']);
    try {
        $stmt = $pdo->prepare('INSERT INTO umpan_balik (`id_aspirasi`, `Tanggal_ tanggapan`, `tanggapan`, `id_admin`) VALUES (:id_asp, :tgl, :tanggapan, :id_admin)');
        $stmt->execute([
            ':id_asp' => $id,
            ':tgl' => date('Y-m-d'),
            ':tanggapan' => $t,
            ':id_admin' => $_SESSION['user_id']
        ]);
        header('Location: tanggapan.php?id=' . $id);
        exit;
    } catch (Exception $e) {
        error_log('Insert tanggapan error: ' . $e->getMessage());
        $errors = 'Gagal menambah tanggapan.';
    }
}

// ambil aspirasi
$stmt = $pdo->prepare('SELECT * FROM aspirasi WHERE id_aspirasi = :id LIMIT 1');
$stmt->execute([':id' => $id]);
$asp = $stmt->fetch();

// ambil tanggapan
$feedbacks = [];
if ($id>0) {
    try {
        $stmt = $pdo->prepare('SELECT u.id_umpan_balik, u.`Tanggal_ tanggapan` AS tanggal, u.tanggapan, a.nama_admin FROM umpan_balik u LEFT JOIN admin a ON u.id_admin = a.id_admin WHERE u.id_aspirasi = :id ORDER BY u.`id_umpan_balik` DESC');
        $stmt->execute([':id' => $id]);
        $feedbacks = $stmt->fetchAll();
    } catch (Exception $e) {
    }
}
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Tanggapan Pengaduan</title>
<link rel="stylesheet" href="../asset/css/style.css">
</head>
<body>
    <div class="dash-layout">
        <?php include __DIR__ . '/admin_sidebar.php'; ?>
        <div class="dash-content">
            <div class="dash-container">
                <div class="dash-card">
                    <a href="admin.php" class="dash-btn dash-btn-secondary" style="margin-bottom:16px; display:inline-block;">&larr; Kembali</a>
                    <h2>Detail Pengaduan</h2>
                    <?php if (!$asp): ?>
                        <p class="text-small">Tidak ditemukan.</p>
                    <?php else: ?>
                        <p><strong>ID:</strong> <?php echo $asp['id_aspirasi']; ?></p>
                        <p><strong>Tanggal:</strong> <?php echo $asp['tanggal_aspirasi']; ?></p>
                        <p><strong>NIS:</strong> <?php echo $asp['nis']; ?></p>
                        <p><strong>Lokasi:</strong> <?php echo htmlspecialchars($asp['lokasi']); ?></p>
                        <p><strong>Keterangan:</strong><br><?php echo nl2br(htmlspecialchars($asp['keterangan'])); ?></p>
                        <p><strong>Status:</strong> <?php echo htmlspecialchars($asp['status']); ?></p>

                        <hr style="margin:20px 0; border:0; border-top:1px solid #eee;">
                        <h3>Tanggapan</h3>
                        <?php if ($errors): ?><div class="dash-badge dash-badge-warn"><?php echo htmlspecialchars($errors); ?></div><?php endif; ?>
                        <form method="post" action="tanggapan.php?id=<?php echo $asp['id_aspirasi']; ?>">
                            <textarea name="tanggapan" class="dash-input" rows="4" style="width:100%" required></textarea>
                            <button type="submit" class="dash-btn" style="margin-top:12px;">Kirim Tanggapan</button>
                        </form>

                        <div style="margin-top:24px;">
                            <?php if (empty($feedbacks)): ?>
                                <p class="text-small">Belum ada tanggapan.</p>
                            <?php else: ?>
                                <ul style="list-style:none; padding:0;">
                                    <?php foreach ($feedbacks as $f): ?>
                                        <li style="background:#f8fafc; padding:12px; border-radius:8px; margin-bottom:10px; border:1px solid #e2e8f0;">
                                            <strong><?php echo htmlspecialchars($f['nama_admin'] ?? 'Admin'); ?></strong> <span class="text-small">(<?php echo $f['tanggal']; ?>)</span>
                                            <div style="margin-top:4px;"><?php echo htmlspecialchars($f['tanggapan']); ?></div>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>