<?php
session_start();
require_once __DIR__ . '/../koneksi.php';

// akses hanya siswa
if (empty($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'siswa') {
    header('Location: login.php');
    exit;
}

$nis = $_SESSION['user_id'];
$pdo = getPDO();

// --- LOGIKA BATALKAN LAPORAN ---
if (isset($_GET['action']) && $_GET['action'] === 'cancel' && isset($_GET['id'])) {
    $id = (int) $_GET['id'];
    // Validasi agar hanya siswa pemilik laporan dan kondisi status belum dikerjakan (HANYA 'diajukan') yang dapat dihapus.
    $stmtCek = $pdo->prepare("SELECT gambar FROM aspirasi WHERE id_aspirasi = :id AND nis = :nis AND status = 'diajukan'");
    $stmtCek->execute([':id' => $id, ':nis' => $nis]);
    $cekAspirasi = $stmtCek->fetch();

    if ($cekAspirasi) {
        $img = $cekAspirasi['gambar'];
        if (!empty($img)) {
            $imgPath = __DIR__ . '/../asset/uploads/' . $img;
            if (file_exists($imgPath) && is_file($imgPath)) unlink($imgPath);
        }
        $pdo->prepare('DELETE FROM aspirasi WHERE id_aspirasi = :id')->execute([':id' => $id]);
        header('Location: siswa_dashboard.php?success_cancel=1');
        exit;
    }
}

// Ambil data siswa
$stmt = $pdo->prepare('SELECT nis, nama_Siswa, kelas FROM siswa WHERE nis = :nis LIMIT 1');
$stmt->execute([':nis' => $nis]);
$siswa = $stmt->fetch();

// Statistik siswa
$total = $pdo->prepare('SELECT COUNT(*) FROM aspirasi WHERE nis = :nis');
$total->execute([':nis' => $nis]);
$totalCount = (int) $total->fetchColumn();

$done = $pdo->prepare("SELECT COUNT(*) FROM aspirasi WHERE nis = :nis AND status = 'selesai'");
$done->execute([':nis' => $nis]);
$doneCount = (int) $done->fetchColumn();

// --- PAGINATION ---
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;
$offset = ($page - 1) * $perPage;

// Count total rows (hanya yang belum selesai)
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM aspirasi WHERE nis = :nis AND status != 'selesai'");
$countStmt->execute([':nis' => $nis]);
$totalRows = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalRows / $perPage));
if ($page > $totalPages) $page = $totalPages;
$offset = ($page - 1) * $perPage;

// Ambil daftar pengaduan siswa dengan pagination (hanya yang belum selesai)
$stmt = $pdo->prepare('
    SELECT a.id_aspirasi, a.tanggal_aspirasi, a.lokasi, a.keterangan, a.status, k.nama_kategori 
    FROM aspirasi a 
    LEFT JOIN kategori k ON a.id_kategori = k.id_kategori 
    WHERE a.nis = :nis AND a.status != "selesai"
    ORDER BY a.tanggal_aspirasi DESC 
    LIMIT :limit OFFSET :offset
');
$stmt->bindValue(':nis', $nis);
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$activeReports = $stmt->fetchAll();

// Menyusun string query URL untuk link halaman pagination (sistem multi halaman)
$qBase = '';

// Ambil semua laporan untuk ditampilkan memutar pada modal Popup (termasuk yang sudah selesai)
$stmtAll = $pdo->prepare('
    SELECT a.id_aspirasi, a.tanggal_aspirasi, a.lokasi, a.keterangan, a.status, a.gambar, k.nama_kategori 
    FROM aspirasi a 
    LEFT JOIN kategori k ON a.id_kategori = k.id_kategori 
    WHERE a.nis = :nis
    ORDER BY a.tanggal_aspirasi DESC
');
$stmtAll->execute([':nis' => $nis]);
$myReports = $stmtAll->fetchAll();
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Dashboard Siswa</title>
<link rel="stylesheet" href="../asset/css/style.css?v=<?php echo time(); ?>">
<!-- SweetAlert2 CSS -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
<style>
/* ===== RESPONSIVE DASHBOARD SISWA ===== */

/* Header card responsive */
.dash-header-card {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 16px;
    flex-wrap: wrap;
}
.dash-header-card .header-actions {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
}

/* Tabel: scroll horizontal di mobile */
.table-wrapper {
    width: 100%;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
}
.table-wrapper .dash-table {
    min-width: 600px;
}

/* ===== PAGINATION STYLES ===== */
.pagination {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    padding: 16px 20px;
    border-top: 1px solid #e2e8f0;
    margin-top: 16px;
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

/* Card list view di mobile (alternatif tabel) */
@media (max-width: 640px) {
    .dash-header-card {
        flex-direction: column;
        align-items: flex-start;
    }
    .dash-header-card .header-actions {
        width: 100%;
    }
    .dash-header-card .header-actions a {
        flex: 1;
        text-align: center;
    }

    .dash-grid {
        grid-template-columns: 1fr 1fr !important;
    }

    /* Sembunyikan kolom kurang penting di mobile */
    .dash-table th:nth-child(1),
    .dash-table td:nth-child(1),
    .dash-table th:nth-child(4),
    .dash-table td:nth-child(4) {
        display: none;
    }

    .table-wrapper .dash-table {
        min-width: 400px;
    }

    /* Modal full screen di mobile */
    .dash-modal {
        width: 100% !important;
        max-width: 100% !important;
        margin: 0 !important;
        border-radius: 16px 16px 0 0 !important;
        position: fixed !important;
        bottom: 0 !important;
        left: 0 !important;
        max-height: 90dvh;
        overflow-y: auto;
    }
    .dash-modal-overlay {
        align-items: flex-end !important;
    }
    
    .pagination {
        flex-direction: column;
        align-items: center;
    }
}

@media (max-width: 480px) {
    .dash-container {
        padding: 12px !important;
    }
    .dash-card {
        padding: 16px !important;
    }
    .page-btn {
        min-width: 32px;
        height: 32px;
        padding: 0 6px;
        font-size: 0.75rem;
    }
    .pagination-info {
        font-size: 0.7rem;
    }
}
</style>
</head>
<body>
    <div class="dash-layout">
        <?php include __DIR__ . '/siswa_sidebar.php'; ?>

        <div class="dash-content">
            <div class="dash-container">

                <!-- Header -->
                <div class="dash-card dash-header-card">
                    <div>
                        <h2 style="margin:0 0 4px;">Halo, <?php echo htmlspecialchars($siswa['nama_Siswa'] ?? 'Siswa'); ?></h2>
                        <div class="text-small">
                            NIS: <?php echo htmlspecialchars($siswa['nis'] ?? '-'); ?>
                            &nbsp;•&nbsp;
                            Kelas: <?php echo htmlspecialchars($siswa['kelas'] ?? '-'); ?>
                        </div>
                    </div>
                    <div class="header-actions">
                        <a href="pengaduan.php" class="dash-btn">+ Buat Pengaduan</a>
                        <a href="../admin/admin.php?action=logout" class="dash-btn dash-btn-danger action-confirm"
                                              data-title="Keluar?" 
                                              data-text="Apakah Anda yakin ingin keluar dari akun ini?"
                                              data-icon="warning" 
                                              data-confirm="Ya, Keluar!" 
                                              data-color="#ef4444">Keluar</a>
                    </div>
                </div>

                <!-- Statistik -->
                <div class="dash-grid" style="margin-bottom:24px;">
                    <div class="dash-stat-widget">
                        <div class="text-small">Total Pengaduan</div>
                        <div style="font-size:1.8rem;font-weight:700;"><?php echo $totalCount; ?></div>
                    </div>
                    <div class="dash-stat-widget" style="border-left-color:#10b981;">
                        <div class="text-small">Selesai</div>
                        <div style="font-size:1.8rem;font-weight:700;color:#059669"><?php echo $doneCount; ?></div>
                    </div>
                </div>
                    
                    <!-- Summary -->
                    <div style="padding: 0 0 12px 0; border-bottom: 1px solid #e2e8f0; margin-bottom: 12px;">
                        <span class="text-small" style="color:#64748b;">
                            Menampilkan <strong><?php echo count($activeReports); ?></strong> dari
                            <strong><?php echo $totalRows; ?></strong> pengaduan yang sedang diproses
                        </span>
                    </div>

                    <div class="table-responsive">
                        <!-- Tabel Daftar Pengaduan Aktif -->
                        <table class="dash-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Tanggal</th>
                                    <th>Kategori</th>
                                    <th>Lokasi</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($activeReports)): ?>
                                    <tr>
                                        <td colspan="6" class="text-small" style="padding:20px; text-align:center;">
                                            Tidak ada pengaduan yang sedang diproses.
                                        </td>
                                    </tr>
                                <?php else: foreach ($activeReports as $r): ?>
                                    <tr>
                                        <td><?php echo $r['id_aspirasi']; ?></td>
                                        <td><?php echo htmlspecialchars($r['tanggal_aspirasi']); ?></td>
                                        <td><?php echo htmlspecialchars($r['nama_kategori'] ?? '-'); ?></td>
                                        <td><?php echo htmlspecialchars($r['lokasi']); ?></td>
                                        <td>
                                            <span class="dash-badge <?php
                                                echo $r['status'] === 'selesai'   ? 'dash-badge-success'
                                                    : ($r['status'] === 'diajukan'  ? 'dash-badge-warn'
                                                    : ($r['status'] === 'pengerjaan'? 'dash-badge-success'
                                                    : 'dash-badge-neutral'));
                                            ?>">
                                                <?php echo htmlspecialchars(ucfirst($r['status'])); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <a href="#" class="detail-btn dash-btn dash-btn-secondary"
                                               data-id="<?php echo $r['id_aspirasi']; ?>"
                                               style="font-size:0.8rem; padding:4px 10px;">Lihat</a>
                                            <?php if ($r['status'] === 'diajukan'): ?>
                                                <a href="siswa_dashboard.php?action=cancel&id=<?php echo $r['id_aspirasi']; ?>" 
                                                   class="dash-btn dash-btn-danger action-confirm"
                                                   data-title="Batalkan Laporan?" 
                                                   data-text="Apakah Anda yakin ingin membatalkan (menghapus) laporan ini?"
                                                   data-icon="warning" 
                                                   data-confirm="Ya, Batalkan!" 
                                                   data-color="#ef4444"
                                                   style="font-size:0.8rem; padding:4px 10px; margin-left:4px;">Batalkan</a>
                                            <?php endif; ?>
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
                </div>

                <!-- Modals -->
                <?php foreach ($myReports as $r): ?>
                    <?php
                        $fbStmt = $pdo->prepare('SELECT u.`Tanggal_ tanggapan` AS tanggal, u.tanggapan, a.nama_admin FROM umpan_balik u LEFT JOIN admin a ON u.id_admin = a.id_admin WHERE u.id_aspirasi = :id ORDER BY u.id_umpan_balik ASC');
                        $fbStmt->execute([':id' => $r['id_aspirasi']]);
                        $feedbacks = $fbStmt->fetchAll();
                    ?>
                    <div class="dash-modal-overlay" id="modal-<?php echo $r['id_aspirasi']; ?>" style="display:none;">
                        <div class="dash-modal">
                            <button class="dash-modal-close" data-id="<?php echo $r['id_aspirasi']; ?>">×</button>
                            <h3 style="margin-top:0;">Rincian Pengaduan #<?php echo $r['id_aspirasi']; ?></h3>
                            <p class="text-small">Tanggal: <?php echo htmlspecialchars($r['tanggal_aspirasi']); ?></p>

                            <div style="margin:16px 0; display:flex; flex-direction:column; gap:8px;">
                                <p style="margin:0;"><strong>Kategori:</strong> <?php echo htmlspecialchars($r['nama_kategori'] ?? '-'); ?></p>
                                <p style="margin:0;"><strong>Lokasi:</strong> <?php echo htmlspecialchars($r['lokasi']); ?></p>
                                <p style="margin:0;">
                                    <strong>Status:</strong>
                                    <span class="dash-badge <?php
                                        echo $r['status'] === 'selesai'    ? 'dash-badge-success'
                                            : ($r['status'] === 'diajukan'   ? 'dash-badge-warn'
                                            : ($r['status'] === 'pengerjaan' ? 'dash-badge-success'
                                            : 'dash-badge-neutral'));
                                    ?>">
                                        <?php echo htmlspecialchars(ucfirst($r['status'])); ?>
                                    </span>
                                </p>
                                <p style="margin:0;"><strong>Keterangan:</strong><br>
                                    <span style="color:#475569;"><?php echo nl2br(htmlspecialchars($r['keterangan'])); ?></span>
                                </p>
                            </div>
                            
                            <?php if (!empty($r['gambar'])): ?>
                                <div style="margin:16px 0;">
                                    <strong>Gambar:</strong><br>
                                    <img src="../asset/uploads/<?php echo htmlspecialchars($r['gambar']); ?>" alt="Lampiran" style="max-width:100%; border-radius:8px; border:1px solid #e2e8f0; margin-top:8px;">
                                </div>
                            <?php endif; ?>

                            <hr style="margin:16px 0; border:0; border-top:1px solid #e2e8f0;">
                            <h4 style="margin:0 0 12px;">Tanggapan Admin</h4>
                            <?php if (empty($feedbacks)): ?>
                                <p class="text-small" style="color:#94a3b8; font-style:italic;">Belum ada tanggapan dari admin.</p>
                            <?php else: ?>
                                <ul style="list-style:none; padding:0; margin:0; display:flex; flex-direction:column; gap:8px;">
                                    <?php foreach ($feedbacks as $f): ?>
                                        <li style="background:#f8fafc; padding:12px; border-radius:8px; border:1px solid #e2e8f0;">
                                            <div style="display:flex; justify-content:space-between; flex-wrap:wrap; gap:4px; margin-bottom:6px;">
                                                <strong><?php echo htmlspecialchars($f['nama_admin'] ?? 'Admin'); ?></strong>
                                                <span class="text-small" style="color:#94a3b8;"><?php echo htmlspecialchars($f['tanggal']); ?></span>
                                            </div>
                                            <div style="color:#334155;"><?php echo nl2br(htmlspecialchars($f['tanggapan'])); ?></div>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>

            </div><!-- /dash-container -->
        </div><!-- /dash-content -->
    </div><!-- /dash-layout -->

    <script>
    document.addEventListener('DOMContentLoaded', function () {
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
        
        <?php if (isset($_GET['success_cancel'])): ?>
        Swal.fire({
            toast: true,
            position: 'top-end',
            icon: 'success',
            title: 'Laporan berhasil dibatalkan dan dihapus.',
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true
        });
        <?php endif; ?>
    });
    </script>
    <!-- SweetAlert2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</body>
</html>