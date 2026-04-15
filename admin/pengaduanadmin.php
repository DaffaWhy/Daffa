<?php
session_start();
require_once __DIR__ . '/../koneksi.php';

// hanya admin
if (empty($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'admin') {
    header('Location: login.php');
    exit;
}

$pdo = getPDO();

// Menangani Logika Memulai Laporan (Ubah Status ke Pengerjaan)
if (isset($_GET['action']) && $_GET['action'] === 'start' && isset($_GET['id'])) {
    $id = (int) $_GET['id'];
    $pdo->prepare("UPDATE aspirasi SET status = 'pengerjaan' WHERE id_aspirasi = :id AND status = 'diajukan'")
        ->execute([':id' => $id]);
    header('Location: pengaduanadmin.php?success_start=1');
    exit;
}

// Menangani Logika Selesai Laporan (Ubah Status ke Selesai)
if (isset($_GET['action']) && $_GET['action'] === 'complete' && isset($_GET['id'])) {
    $id = (int) $_GET['id'];
    $pdo->prepare("UPDATE aspirasi SET status = 'selesai' WHERE id_aspirasi = :id AND status IN ('diajukan','pengerjaan')")
        ->execute([':id' => $id]);
    header('Location: pengaduanadmin.php?success_complete=1');
    exit;
}

// Menangani Hapus Laporan
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $id = (int) $_GET['id'];
    $pdo->prepare('DELETE FROM umpan_balik WHERE id_aspirasi = :id')->execute([':id' => $id]);
    $stmtImg = $pdo->prepare('SELECT gambar FROM aspirasi WHERE id_aspirasi = :id');
    $stmtImg->execute([':id' => $id]);
    $img = $stmtImg->fetchColumn();
    if (!empty($img)) {
        $imgPath = __DIR__ . '/../asset/uploads/' . $img;
        if (file_exists($imgPath) && is_file($imgPath)) unlink($imgPath);
    }
    $pdo->prepare('DELETE FROM aspirasi WHERE id_aspirasi = :id')->execute([':id' => $id]);
    header('Location: pengaduanadmin.php');
    exit;
}

// Logika Tanggapan Admin (Umpan Balik)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'tanggapi') {
    $id = (int) $_POST['id_aspirasi'];
    $tanggapan = trim($_POST['tanggapan']);
    if ($tanggapan !== '') {
        $user_id = $_SESSION['user_id'];
        $tanggal_feedback = date('Y-m-d H:i:s');
        try {
            $stmt = $pdo->prepare('INSERT INTO umpan_balik (tanggapan, id_aspirasi, id_admin, `Tanggal_ tanggapan`) VALUES (:tanggapan, :id_aspirasi, :id_admin, :tanggal)');
            $stmt->execute([
                ':tanggapan' => $tanggapan,
                ':id_aspirasi' => $id,
                ':id_admin' => $user_id,
                ':tanggal' => $tanggal_feedback
            ]);
            
            $update = $pdo->prepare("UPDATE aspirasi SET status = 'pengerjaan' WHERE id_aspirasi = :id AND status = 'diajukan'");
            $update->execute([':id' => $id]);
            
        } catch (Exception $e) {
            error_log('Tanggapan error: ' . $e->getMessage());
        }
    }
    header('Location: pengaduanadmin.php?success_reply=1');
    exit;
}

// Filter, pencarian, pagination
$q       = trim($_GET['q'] ?? '');
$status  = trim($_GET['status'] ?? 'active');
$page    = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;
$offset  = ($page - 1) * $perPage;

$params = [];
$where  = [];

if ($q !== '') {
    $where[] = '(s.nama_Siswa LIKE :q1 OR a.nis LIKE :q2 OR a.lokasi LIKE :q3 OR a.keterangan LIKE :q4)';
    $params[':q1'] = "%$q%";
    $params[':q2'] = "%$q%";
    $params[':q3'] = "%$q%";
    $params[':q4'] = "%$q%";
}

if ($status === 'active') {
    $where[] = "a.status IN ('diajukan','pengerjaan')";
} elseif (in_array($status, ['diajukan', 'pengerjaan', 'selesai'])) {
    $where[] = 'a.status = :status';
    $params[':status'] = $status;
}

$whereSql = count($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// Menghitung jumlah total laporan untuk pagination
$countStmt = $pdo->prepare(
    "SELECT COUNT(*) FROM aspirasi a
     LEFT JOIN kategori k ON a.id_kategori = k.id_kategori
     LEFT JOIN siswa s ON a.nis = s.nis
     $whereSql"
);
$countStmt->execute($params);
$totalRows  = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalRows / $perPage));
if ($page > $totalPages) $page = $totalPages;
$offset = ($page - 1) * $perPage;

// Mengambil baris data yang difilter dan dipaginate
$dataStmt = $pdo->prepare(
    "SELECT a.id_aspirasi, a.tanggal_aspirasi, a.lokasi, a.keterangan, a.status, a.gambar,
            k.nama_kategori, s.nama_Siswa, s.nis
     FROM aspirasi a
     LEFT JOIN kategori k ON a.id_kategori = k.id_kategori
     LEFT JOIN siswa s ON a.nis = s.nis
     $whereSql
     ORDER BY a.tanggal_aspirasi DESC
     LIMIT :limit OFFSET :offset"
);
foreach ($params as $key => $val) {
    $dataStmt->bindValue($key, $val);
}
$dataStmt->bindValue(':limit',  $perPage, PDO::PARAM_INT);
$dataStmt->bindValue(':offset', $offset,  PDO::PARAM_INT);
$dataStmt->execute();
$rows = $dataStmt->fetchAll();

// Ambil nama admin
$stmtAdmin = $pdo->prepare("SELECT nama_admin FROM admin WHERE id_admin = :id");
$stmtAdmin->execute([':id' => $_SESSION['user_id']]);
$adminData  = $stmtAdmin->fetch();
$nama_admin = htmlspecialchars($adminData['nama_admin'] ?? ($_SESSION['username'] ?? 'Admin'));

function badgeClass($status) {
    switch ($status) {
        case 'diajukan':   return 'dash-badge-warn';
        case 'pengerjaan': return 'dash-badge-success';
        case 'selesai':    return 'dash-badge-success';
        default:           return 'dash-badge-neutral';
    }
}

// Build query string for pagination links
$qBase = http_build_query(array_filter([
    'q'      => $q,
    'status' => $status,
]));
$qBase = $qBase ? $qBase . '&' : '';
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Pengaduan Admin</title>
    <link rel="stylesheet" href="../asset/css/style.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <style>
    /* ===== RESPONSIVE STYLES ===== */
    @media (max-width: 768px) {
        .dash-card[style*="display:flex"] {
            flex-direction: column !important;
            align-items: flex-start !important;
            gap: 12px !important;
        }
        .dash-form-inline {
            flex-direction: column !important;
            width: 100% !important;
            gap: 8px !important;
        }
        .dash-form-inline .dash-input,
        .dash-form-inline .dash-select {
            width: 100% !important;
        }
        .dash-card[style*="padding:0"] { overflow-x: auto !important; }
        .dash-table { min-width: 700px; }
        .dash-table th:nth-child(2),
        .dash-table td:nth-child(2) { display: none; }
        .dash-modal-overlay { align-items: flex-end !important; }
        .dash-modal {
            width: 100% !important;
            max-width: 100% !important;
            margin: 0 !important;
            border-radius: 20px 20px 0 0 !important;
            max-height: 90vh !important;
            overflow-y: auto !important;
        }
    }
    @media (max-width: 480px) {
        .dash-table { min-width: 600px; }
        .dash-table td, .dash-table th { padding: 8px 6px !important; font-size: 0.75rem !important; }
        .detail-btn, .dash-btn-success, .dash-btn-danger { font-size: 0.7rem !important; padding: 4px 8px !important; }
        .dash-badge { font-size: 0.7rem !important; padding: 2px 6px !important; }
        .dash-modal { padding: 16px !important; }
        .dash-modal h3, .dash-modal h4 { font-size: 1rem !important; }
        .dash-modal p { font-size: 0.8rem !important; }
        .dash-modal textarea { font-size: 0.8rem !important; }
    }

    /* ===== PAGINATION ===== */
    .pagination {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        padding: 16px 20px;
        border-top: 1px solid #e2e8f0;
    }
    .pagination-info {
        font-size: 0.8rem;
        color: #64748b;
    }
    .pagination-links {
        display: flex;
        align-items: center;
        gap: 4px;
        flex-wrap: wrap;
    }
    .page-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 36px;
        height: 36px;
        padding: 0 10px;
        border-radius: 8px;
        text-decoration: none;
        border: 1px solid #e2e8f0;
        color: #475569;
        font-size: 0.85rem;
        transition: all 0.15s;
        background: #fff;
    }
    .page-btn:hover { background: #f1f5f9; border-color: #cbd5e1; }
    .page-btn.active { background: #1e293b; color: #fff; border-color: #1e293b; font-weight: 600; }
    .page-btn.disabled { color: #cbd5e1; pointer-events: none; }
    .page-ellipsis { color: #94a3b8; padding: 0 4px; font-size: 0.85rem; }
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

                <!-- Header -->
                <div class="dash-card" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
                    <div>
                        <h2>Daftar Pengaduan Sarana Sekolah</h2>
                        <p class="text-small">Manajemen pengaduan sarana sekolah</p>
                    </div>
                    <div class="dash-form-inline" style="margin-bottom:0;">
                        <form method="get" class="dash-form-inline" style="margin-bottom:0; display:flex; gap:8px;">
                            <input type="text" name="q" class="dash-input" placeholder="Cari..."
                                value="<?php echo htmlspecialchars($q); ?>">
                            <select name="status" class="dash-select" onchange="this.form.submit()">
                                <option value="active"     <?php if ($status === 'active')     echo 'selected'; ?>>Masih Aktif</option>
                                <option value="diajukan"   <?php if ($status === 'diajukan')   echo 'selected'; ?>>Diajukan</option>
                                <option value="pengerjaan" <?php if ($status === 'pengerjaan') echo 'selected'; ?>>Pengerjaan</option>
                            </select>
                        </form>
                        <a href="pengaduan_history.php" class="dash-btn dash-btn-secondary">Riwayat</a>
                    </div>
                </div>

                <!-- Table -->
                <div class="dash-card" style="padding:0; overflow:hidden;">

                    <!-- Summary -->
                    <div style="padding: 12px 20px; border-bottom: 1px solid #e2e8f0;">
                        <span class="text-small" style="color:#64748b;">
                            Menampilkan <strong><?php echo count($rows); ?></strong> dari
                            <strong><?php echo $totalRows; ?></strong> pengaduan
                            <?php if ($q || $status !== 'active'): ?>
                                &mdash; <em>filter aktif</em>
                            <?php endif; ?>
                        </span>
                    </div>

                <div class="table-responsive">
                    <table class="dash-table">
                        <thead>
                            <tr>
                                <th>Nama</th>
                                <th>NIS</th>
                                <th>Tanggal Pengajuan</th>
                                <th>Lokasi</th>
                                <th>Kategori</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($rows)): ?>
                                <tr>
                                    <td colspan="7" class="text-small" style="padding:32px; text-align:center; color:#94a3b8;">
                                        Belum ada pengaduan.
                                    </td>
                                </tr>
                            <?php else: foreach ($rows as $r): ?>
                                <tr>
                                    <td>
                                        <div style="font-weight:600"><?php echo htmlspecialchars($r['nama_Siswa'] ?? '—'); ?></div>
                                    </div>
                                    <td><?php echo htmlspecialchars($r['nis'] ?? '-'); ?></td>
                                    <td class="text-small"><?php echo htmlspecialchars($r['tanggal_aspirasi']); ?></td>
                                    <td class="text-small"><?php echo htmlspecialchars($r['lokasi'] ?? '-'); ?></td>
                                    <td><?php echo htmlspecialchars($r['nama_kategori'] ?? '—'); ?></td>
                                    <td>
                                        <span class="dash-badge <?php echo badgeClass($r['status']); ?>">
                                            <?php echo htmlspecialchars(ucfirst($r['status'])); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="table-actions">
                                            <a href="#" class="detail-btn dash-btn dash-btn-secondary table-btn"
                                                data-id="<?php echo $r['id_aspirasi']; ?>">Rincian</a>
                                            <?php if ($r['status'] === 'diajukan'): ?>
                                                <a href="pengaduanadmin.php?action=start&id=<?php echo $r['id_aspirasi']; ?>"
                                                    class="dash-btn dash-btn-success table-btn action-confirm"
                                                    data-title="Mulai Pengerjaan?"
                                                    data-text="Laporan ini akan diubah statusnya menjadi pengerjaan."
                                                    data-icon="info"
                                                    data-confirm="Mulai">Mulai</a>
                                            <?php elseif ($r['status'] === 'pengerjaan'): ?>
                                                <a href="pengaduanadmin.php?action=complete&id=<?php echo $r['id_aspirasi']; ?>"
                                                    class="dash-btn dash-btn-success table-btn action-confirm"
                                                    data-title="Tandai Selesai?"
                                                    data-text="Tandai laporan ini sebagai selesai ditangani?"
                                                    data-icon="success"
                                                    data-confirm="Selesai">Selesai</a>
                                            <?php endif; ?>
                                            <a href="pengaduanadmin.php?action=delete&id=<?php echo $r['id_aspirasi']; ?>"
                                                class="dash-btn dash-btn-danger table-btn action-confirm"
                                                data-title="Hapus Laporan?"
                                                data-text="Tindakan ini akan menghapus laporan beserta tanggapannya secara permanen!"
                                                data-icon="warning"
                                                data-confirm="Ya, Hapus!"
                                                data-color="#ef4444">Hapus</a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                    </div>

                    <!-- Pagination -->
                    <?php if ($totalPages > 1): ?>
                    <div class="pagination">
                        <div class="pagination-info">
                            Halaman <strong><?php echo $page; ?></strong> dari <strong><?php echo $totalPages; ?></strong>
                            &nbsp;·&nbsp; Total <strong><?php echo $totalRows; ?></strong> data
                        </div>
                        <div class="pagination-links">
                            <!-- First & Prev -->
                            <?php if ($page > 1): ?>
                                <a href="?<?php echo $qBase; ?>page=1" class="page-btn" title="Halaman pertama">&laquo;</a>
                                <a href="?<?php echo $qBase; ?>page=<?php echo $page - 1; ?>" class="page-btn">&lsaquo;</a>
                            <?php else: ?>
                                <span class="page-btn disabled">&laquo;</span>
                                <span class="page-btn disabled">&lsaquo;</span>
                            <?php endif; ?>

                            <!-- Page numbers -->
                            <?php
                            $pStart = max(1, $page - 2);
                            $pEnd   = min($totalPages, $page + 2);
                            if ($pStart > 1) {
                                echo '<a href="?' . $qBase . 'page=1" class="page-btn">1</a>';
                                if ($pStart > 2) echo '<span class="page-ellipsis">…</span>';
                            }
                            for ($p = $pStart; $p <= $pEnd; $p++):
                            ?>
                                <?php if ($p === $page): ?>
                                    <span class="page-btn active"><?php echo $p; ?></span>
                                <?php else: ?>
                                    <a href="?<?php echo $qBase; ?>page=<?php echo $p; ?>" class="page-btn"><?php echo $p; ?></a>
                                <?php endif; ?>
                            <?php endfor; ?>
                            <?php
                            if ($pEnd < $totalPages) {
                                if ($pEnd < $totalPages - 1) echo '<span class="page-ellipsis">…</span>';
                                echo '<a href="?' . $qBase . 'page=' . $totalPages . '" class="page-btn">' . $totalPages . '</a>';
                            }
                            ?>

                            <!-- Next & Last -->
                            <?php if ($page < $totalPages): ?>
                                <a href="?<?php echo $qBase; ?>page=<?php echo $page + 1; ?>" class="page-btn">&rsaquo;</a>
                                <a href="?<?php echo $qBase; ?>page=<?php echo $totalPages; ?>" class="page-btn" title="Halaman terakhir">&raquo;</a>
                            <?php else: ?>
                                <span class="page-btn disabled">&rsaquo;</span>
                                <span class="page-btn disabled">&raquo;</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                </div><!-- /dash-card table -->

                <!-- Modals (only current page rows) -->
                <?php foreach ($rows as $r): ?>
                    <?php
                    $fbStmt = $pdo->prepare('SELECT u.`Tanggal_ tanggapan` AS tanggal, u.tanggapan, a.nama_admin FROM umpan_balik u LEFT JOIN admin a ON u.id_admin = a.id_admin WHERE u.id_aspirasi = :id ORDER BY u.id_umpan_balik ASC');
                    $fbStmt->execute([':id' => $r['id_aspirasi']]);
                    $feedbacks = $fbStmt->fetchAll();
                    ?>
                    <div class="dash-modal-overlay" id="modal-<?php echo $r['id_aspirasi']; ?>" style="display:none;">
                        <div class="dash-modal">
                            <button class="dash-modal-close" data-id="<?php echo $r['id_aspirasi']; ?>">×</button>
                            <h3>Rincian Pengaduan</h3>
                            <p><strong>Nama:</strong> <?php echo htmlspecialchars($r['nama_Siswa'] ?? '-'); ?> &nbsp;
                                <strong>NIS:</strong> <?php echo htmlspecialchars($r['nis'] ?? '-'); ?></p>
                            <p><strong>Tanggal:</strong> <?php echo htmlspecialchars($r['tanggal_aspirasi']); ?> &nbsp;
                                <strong>Kategori:</strong> <?php echo htmlspecialchars($r['nama_kategori'] ?? '-'); ?></p>
                            <p><strong>Lokasi:</strong> <?php echo htmlspecialchars($r['lokasi'] ?? '-'); ?></p>
                            <p><strong>Keterangan:</strong><br><?php echo nl2br(htmlspecialchars($r['keterangan'] ?? '-')); ?></p>
                            <?php if (!empty($r['gambar'])): ?>
                                <p><strong>Gambar:</strong><br><img src="../asset/uploads/<?php echo htmlspecialchars($r['gambar']); ?>"
                                        alt="gambar" style="max-width:100%;border-radius:8px;border:1px solid #e2e8f0;margin-top:6px"></p>
                            <?php endif; ?>
                            <p><strong>Status:</strong>
                                <span class="dash-badge <?php echo badgeClass($r['status']); ?>">
                                    <?php echo htmlspecialchars(ucfirst($r['status'])); ?>
                                </span>
                            </p>
                            <hr style="margin:20px 0; border:0; border-top:1px solid #eee;">
                            <h4>Umpan Balik</h4>
                            <?php if (empty($feedbacks)): ?>
                                <p class="text-small">Belum ada tanggapan.</p>
                            <?php else: ?>
                                <ul style="list-style:none; padding:0;">
                                    <?php foreach ($feedbacks as $f): ?>
                                        <li style="background:#f8fafc; padding:10px; border-radius:8px; margin-bottom:8px; border:1px solid #e2e8f0;">
                                            <strong><?php echo htmlspecialchars($f['nama_admin'] ?? 'Admin'); ?></strong>
                                            <span class="text-small">(<?php echo htmlspecialchars($f['tanggal']); ?>)</span>
                                            <div><?php echo nl2br(htmlspecialchars($f['tanggapan'])); ?></div>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                            <hr style="margin:20px 0; border:0; border-top:1px solid #eee;">
                            <h4>Tambah Tanggapan</h4>
                            <form method="post">
                                <input type="hidden" name="action" value="tanggapi">
                                <input type="hidden" name="id_aspirasi" value="<?php echo $r['id_aspirasi']; ?>">
                                <div>
                                    <textarea name="tanggapan" rows="4" class="dash-input"
                                        placeholder="Tulis tanggapan..." required></textarea>
                                </div>
                                <div style="margin-top:8px; text-align:right">
                                    <button type="submit" class="dash-btn">Kirim Tanggapan</button>
                                </div>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>

            </div><!-- /dash-container -->
        </div><!-- /dash-content -->
    </div><!-- /dash-layout -->

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        // Modal detail
        document.querySelectorAll('.detail-btn').forEach(function (btn) {
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                var modal = document.getElementById('modal-' + btn.getAttribute('data-id'));
                if (modal) modal.style.display = 'flex';
            });
        });
        document.querySelectorAll('.dash-modal-close').forEach(function (b) {
            b.addEventListener('click', function () {
                var modal = document.getElementById('modal-' + b.getAttribute('data-id'));
                if (modal) modal.style.display = 'none';
            });
        });
        document.querySelectorAll('.dash-modal-overlay').forEach(function (m) {
            m.addEventListener('click', function (e) {
                if (e.target === m) m.style.display = 'none';
            });
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                document.querySelectorAll('.dash-modal-overlay').forEach(function (m) {
                    m.style.display = 'none';
                });
            }
        });

        // SweetAlert confirmation for action buttons
        document.querySelectorAll('.action-confirm').forEach(function(el) {
            el.addEventListener('click', function(e) {
                e.preventDefault();
                var url = this.getAttribute('href');
                var title = this.getAttribute('data-title');
                var text = this.getAttribute('data-text');
                var icon = this.getAttribute('data-icon');
                var confirmText = this.getAttribute('data-confirm');
                var confirmColor = this.getAttribute('data-color') || '#ef4444';

                Swal.fire({
                    title: title,
                    text: text,
                    icon: icon,
                    showCancelButton: true,
                    confirmButtonColor: confirmColor,
                    cancelButtonColor: '#64748b',
                    confirmButtonText: confirmText,
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.location.href = url;
                    }
                });
            });
        });
    });
    </script>
</body>
</html>