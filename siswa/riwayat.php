<?php
session_start();
require_once __DIR__ . '/../koneksi.php';

// Akses hanya siswa
if (empty($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'siswa') {
    header('Location: login.php');
    exit;
}

$nis = $_SESSION['user_id'];
$pdo = getPDO();

// Ambil data siswa
$stmt = $pdo->prepare('SELECT nis, nama_Siswa, kelas FROM siswa WHERE nis = :nis LIMIT 1');
$stmt->execute([':nis' => $nis]);
$siswa = $stmt->fetch();

// Filter & pencarian
$search   = trim($_GET['search'] ?? '');
$kategori = trim($_GET['kategori'] ?? '');
$page     = max(1, (int) ($_GET['page'] ?? 1));
$perPage  = 10;
$offset   = ($page - 1) * $perPage;

// Semua kategori untuk dropdown
$katList = $pdo->query('SELECT id_kategori, nama_kategori FROM kategori ORDER BY nama_kategori ASC')->fetchAll();

// Bangun query dengan filter (hanya status selesai)
$where  = "WHERE a.nis = :nis AND a.status = 'selesai'";
$params = [':nis' => $nis];

if ($search !== '') {
    $where .= ' AND (a.keterangan LIKE :search OR a.lokasi LIKE :search2 OR k.nama_kategori LIKE :search3)';
    $params[':search']  = '%' . $search . '%';
    $params[':search2'] = '%' . $search . '%';
    $params[':search3'] = '%' . $search . '%';
}
if ($kategori !== '') {
    $where .= ' AND a.id_kategori = :kategori';
    $params[':kategori'] = $kategori;
}

// Total untuk pagination
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM aspirasi a LEFT JOIN kategori k ON a.id_kategori = k.id_kategori $where");
$countStmt->execute($params);
$totalRows  = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalRows / $perPage));

// Ambil data
$dataStmt = $pdo->prepare(
    "SELECT a.id_aspirasi, a.tanggal_aspirasi, a.lokasi, a.keterangan, a.status, a.gambar,
            k.nama_kategori
     FROM aspirasi a
     LEFT JOIN kategori k ON a.id_kategori = k.id_kategori
     $where
     ORDER BY a.tanggal_aspirasi DESC
     LIMIT :limit OFFSET :offset"
);
foreach ($params as $key => $val) {
    $dataStmt->bindValue($key, $val);
}
$dataStmt->bindValue(':limit',  $perPage, PDO::PARAM_INT);
$dataStmt->bindValue(':offset', $offset,  PDO::PARAM_INT);
$dataStmt->execute();
$riwayat = $dataStmt->fetchAll();
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Riwayat – Siswa</title>
<link rel="stylesheet" href="../asset/css/style.css?v=<?php echo time(); ?>">
<!-- SweetAlert2 CSS -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
<style>
/* ===== RESPONSIVE STYLES ===== */
@media (max-width: 768px) {
    /* Header */
    .dash-card[style*="display:flex"] {
        flex-direction: column !important;
        align-items: flex-start !important;
        gap: 12px !important;
    }
    
    /* Filter form */
    .dash-card form > div {
        flex-direction: column !important;
        align-items: stretch !important;
    }
    
    .dash-card form > div > div {
        width: 100% !important;
        min-width: auto !important;
    }
    
    .dash-card form > div > div:last-child {
        display: flex;
        gap: 10px;
    }
    
    .dash-card form button,
    .dash-card form a {
        flex: 1;
        text-align: center;
    }
    
    /* Tabel - hide kolom No dan Lokasi di mobile */
    .dash-table th:nth-child(1),
    .dash-table td:nth-child(1),
    .dash-table th:nth-child(4),
    .dash-table td:nth-child(4) {
        display: none;
    }
    
    /* Membuat tabel scroll horizontal */
    .dash-card[style*="padding: 0"] {
        overflow-x: auto !important;
    }
    
    .dash-table {
        min-width: 500px;
    }
    
    /* Pagination */
    .pagination-container {
        flex-wrap: wrap !important;
        gap: 8px !important;
    }
    
    .pagination-container a,
    .pagination-container span {
        min-width: 32px !important;
        height: 32px !important;
        font-size: 0.75rem !important;
    }
}

@media (max-width: 480px) {
    /* Summary text */
    .summary-text {
        font-size: 0.7rem !important;
    }
    
    /* Badge */
    .dash-badge {
        font-size: 0.7rem !important;
        padding: 2px 8px !important;
    }
    
    /* Detail button */
    .detail-btn {
        font-size: 0.7rem !important;
        padding: 4px 8px !important;
    }
    
    /* Table cells */
    .dash-table td {
        padding: 8px 10px !important;
        font-size: 0.8rem !important;
    }
    
    .dash-table th {
        padding: 8px 10px !important;
        font-size: 0.7rem !important;
    }
    
    /* Modal untuk mobile */
    .dash-modal {
        width: 95% !important;
        max-width: 95% !important;
        margin: 10px !important;
        padding: 20px !important;
    }
    
    .detail-grid {
        grid-template-columns: 80px 1fr !important;
        gap: 6px !important;
    }
    
    .detail-label {
        font-size: 0.7rem !important;
    }
    
    .detail-value {
        font-size: 0.8rem !important;
    }
    
    .keterangan-box {
        font-size: 0.8rem !important;
        padding: 8px !important;
    }
}

/* Tablet (769px - 1024px) */
@media (min-width: 769px) and (max-width: 1024px) {
    .dash-table th,
    .dash-table td {
        padding: 10px 12px !important;
        font-size: 0.8rem !important;
    }
    
    .pagination-container a,
    .pagination-container span {
        min-width: 34px !important;
        height: 34px !important;
    }
}

/* Modal responsive */
@media (max-width: 768px) {
    .dash-modal-overlay {
        padding: 0 !important;
        align-items: flex-end !important;
    }
    
    .dash-modal {
        width: 100% !important;
        max-width: 100% !important;
        margin: 0 !important;
        border-radius: 20px 20px 0 0 !important;
        max-height: 90vh !important;
        overflow-y: auto !important;
    }
    
    .modal-done-header {
        flex-direction: column !important;
        text-align: center !important;
    }
}

/* Landscape mode */
@media (max-width: 768px) and (orientation: landscape) {
    .dash-modal {
        max-height: 85vh !important;
    }
    
    .detail-grid {
        grid-template-columns: 100px 1fr !important;
    }
}
</style>
</head>
<body>
<div class="dash-layout">
    <?php include __DIR__ . '/siswa_sidebar.php'; ?>

    <div class="dash-content">
        <header class="dash-topbar">
            <div style="font-weight:700">Halo, <?php echo htmlspecialchars($siswa['nama_Siswa'] ?? 'Siswa'); ?></div>
        </header>
        
        <div class="dash-container">
            <!-- Header Card -->
            <div class="dash-card" style="display:flex; justify-content:space-between; align-items:center;">
                <div class="dash-header-title">
                    <h2>Riwayat Pengaduan</h2>
                    <p class="text-small">Arsip pengaduan yang telah selesai ditangani</p>
                </div>
            </div>

            <!-- Filter Card -->
            <div class="dash-card">
                <form method="GET" action="">
                    <div style="display: flex; gap: 12px; flex-wrap: wrap; align-items: flex-end;">
                        <div style="flex: 1; min-width: 200px;">
                            <label class="text-small" style="display: block; margin-bottom: 6px; color: #64748b;">Cari</label>
                            <input type="text" 
                                   name="search" 
                                   placeholder="Cari kategori, lokasi, keterangan…"
                                   value="<?php echo htmlspecialchars($search); ?>"
                                   style="width: 100%; padding: 8px 12px; border: 1px solid #e2e8f0; border-radius: 8px; font-size: 0.875rem;">
                        </div>
                        <div style="min-width: 180px;">
                            <label class="text-small" style="display: block; margin-bottom: 6px; color: #64748b;">Kategori</label>
                            <select name="kategori" style="width: 100%; padding: 8px 12px; border: 1px solid #e2e8f0; border-radius: 8px; font-size: 0.875rem;">
                                <option value="">Semua Kategori</option>
                                <?php foreach ($katList as $k): ?>
                                    <option value="<?php echo $k['id_kategori']; ?>"
                                        <?php echo ($kategori == $k['id_kategori']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($k['nama_kategori']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div style="display: flex; gap: 8px;">
                            <button type="submit" class="dash-btn dash-btn-secondary">Cari</button>
                            <?php if ($search !== '' || $kategori !== ''): ?>
                                <a href="riwayat.php" class="dash-btn" style="background: #f1f5f9; color: #475569;">Atur Ulang</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Tabel Card -->
            <div class="dash-card" style="padding: 0; overflow: hidden;">
                <div style="padding: 16px 20px; border-bottom: 1px solid #e2e8f0;">
                    <span class="text-small summary-text" style="color: #64748b;">
                        Menampilkan <strong><?php echo count($riwayat); ?></strong> dari 
                        <strong><?php echo $totalRows; ?></strong> pengaduan selesai
                        <?php if ($search !== '' || $kategori !== ''): ?>
                            &mdash; <em>filter aktif</em>
                        <?php endif; ?>
                    </span>
                </div>
                
                <div class="table-responsive">
                    <table class="dash-table">
                        <thead>
                                <th>No</th>
                                <th>Tanggal</th>
                                <th>Kategori</th>
                                <th>Lokasi</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </thead>
                        <tbody>
                            <?php if (empty($riwayat)): ?>
                                <tr>
                                    <td colspan="6" class="text-small" style="padding: 40px; text-align: center;">
                                        <div style="color: #94a3b8;">
                                            <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="margin-bottom: 12px;">
                                                <circle cx="12" cy="12" r="10"/>
                                                <path d="M8 15s1.5-2 4-2 4 2 4 2"/>
                                                <line x1="9" y1="9" x2="9.01" y2="9"/>
                                                <line x1="15" y1="9" x2="15.01" y2="9"/>
                                            </svg>
                                            <p>Belum ada pengaduan selesai<?php echo ($search || $kategori) ? ' yang sesuai filter' : ''; ?>.</p>
                                        </div>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($riwayat as $i => $r): ?>
                                    <tr>
                                        <td style="color: #94a3b8; width: 60px;"><?php echo $offset + $i + 1; ?></td>
                                        <td style="white-space: nowrap;"><?php echo htmlspecialchars($r['tanggal_aspirasi']); ?></td>
                                        <td><?php echo htmlspecialchars($r['nama_kategori'] ?? '-'); ?></td>
                                        <td><?php echo htmlspecialchars($r['lokasi']); ?></td>
                                        <td>
                                            <span class="dash-badge dash-badge-success" style="background: #d1fae5; color: #065f46;">
                                                Selesai
                                            </span>
                                        </td>
                                        <td>
                                            <a href="#"
                                               class="detail-btn dash-btn dash-btn-secondary"
                                               data-id="<?php echo $r['id_aspirasi']; ?>"
                                               style="font-size: 0.8rem; padding: 6px 12px;">
                                                Rincian
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <?php if ($totalPages > 1):
                    $qBase = http_build_query(array_filter(['search' => $search, 'kategori' => $kategori]));
                    $qBase = $qBase ? $qBase . '&' : '';
                ?>
                <div class="pagination-container" style="display: flex; align-items: center; justify-content: center; gap: 6px; padding: 20px; border-top: 1px solid #e2e8f0; flex-wrap: wrap;">
                    <!-- Prev -->
                    <?php if ($page > 1): ?>
                        <a href="?<?php echo $qBase; ?>page=<?php echo $page - 1; ?>" 
                           style="display: inline-flex; align-items: center; justify-content: center; min-width: 36px; height: 36px; padding: 0 10px; border-radius: 8px; text-decoration: none; border: 1px solid #e2e8f0; color: #475569; transition: all 0.2s;">&laquo;</a>
                    <?php else: ?>
                        <span style="display: inline-flex; align-items: center; justify-content: center; min-width: 36px; height: 36px; padding: 0 10px; border-radius: 8px; border: 1px solid #e2e8f0; color: #cbd5e1;">&laquo;</span>
                    <?php endif; ?>

                    <!-- Nomor halaman -->
                    <?php
                    $pStart = max(1, $page - 2);
                    $pEnd   = min($totalPages, $page + 2);
                    if ($pStart > 1) {
                        echo '<a href="?' . $qBase . 'page=1" style="display: inline-flex; align-items: center; justify-content: center; min-width: 36px; height: 36px; padding: 0 10px; border-radius: 8px; text-decoration: none; border: 1px solid #e2e8f0; color: #475569;">1</a>';
                        if ($pStart > 2) echo '<span style="color: #94a3b8;">…</span>';
                    }
                    for ($p = $pStart; $p <= $pEnd; $p++):
                    ?>
                        <?php if ($p === $page): ?>
                            <span style="display: inline-flex; align-items: center; justify-content: center; min-width: 36px; height: 36px; padding: 0 10px; border-radius: 8px; background: #1e293b; color: #fff; font-weight: 600;"><?php echo $p; ?></span>
                        <?php else: ?>
                            <a href="?<?php echo $qBase; ?>page=<?php echo $p; ?>" 
                               style="display: inline-flex; align-items: center; justify-content: center; min-width: 36px; height: 36px; padding: 0 10px; border-radius: 8px; text-decoration: none; border: 1px solid #e2e8f0; color: #475569;"><?php echo $p; ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    <?php
                    if ($pEnd < $totalPages) {
                        if ($pEnd < $totalPages - 1) echo '<span style="color: #94a3b8;">…</span>';
                        echo '<a href="?' . $qBase . 'page=' . $totalPages . '" style="display: inline-flex; align-items: center; justify-content: center; min-width: 36px; height: 36px; padding: 0 10px; border-radius: 8px; text-decoration: none; border: 1px solid #e2e8f0; color: #475569;">' . $totalPages . '</a>';
                    }
                    ?>

                    <!-- Next -->
                    <?php if ($page < $totalPages): ?>
                        <a href="?<?php echo $qBase; ?>page=<?php echo $page + 1; ?>" 
                           style="display: inline-flex; align-items: center; justify-content: center; min-width: 36px; height: 36px; padding: 0 10px; border-radius: 8px; text-decoration: none; border: 1px solid #e2e8f0; color: #475569;">&raquo;</a>
                    <?php else: ?>
                        <span style="display: inline-flex; align-items: center; justify-content: center; min-width: 36px; height: 36px; padding: 0 10px; border-radius: 8px; border: 1px solid #e2e8f0; color: #cbd5e1;">&raquo;</span>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Modal Rincian -->
<?php foreach ($riwayat as $r):
    $fbStmt = $pdo->prepare(
        'SELECT u.`Tanggal_ tanggapan` AS tanggal, u.tanggapan, a.nama_admin
         FROM umpan_balik u
         LEFT JOIN admin a ON u.id_admin = a.id_admin
         WHERE u.id_aspirasi = :id
         ORDER BY u.id_umpan_balik ASC'
    );
    $fbStmt->execute([':id' => $r['id_aspirasi']]);
    $feedbacks = $fbStmt->fetchAll();
?>
<div class="dash-modal-overlay" id="modal-<?php echo $r['id_aspirasi']; ?>" style="display:none;">
    <div class="dash-modal">
        <button class="dash-modal-close" data-id="<?php echo $r['id_aspirasi']; ?>">×</button>
        
        <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 20px; padding-bottom: 16px; border-bottom: 1px solid #e2e8f0;">
            <div style="width: 44px; height: 44px; border-radius: 50%; background: #d1fae5; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#059669" stroke-width="2.5">
                    <polyline points="20 6 9 17 4 12"/>
                </svg>
            </div>
            <div>
                <h3 style="margin: 0 0 4px; font-size: 1rem;">Rincian Pengaduan #<?php echo $r['id_aspirasi']; ?></h3>
                <span class="text-small" style="color: #64748b;"><?php echo htmlspecialchars($r['tanggal_aspirasi']); ?></span>
            </div>
        </div>

        <div class="detail-grid" style="display: grid; grid-template-columns: 100px 1fr; gap: 8px 12px; margin-bottom: 20px;">
            <span class="detail-label" style="color: #94a3b8; font-size: 0.8rem; font-weight: 600;">Kategori</span>
            <span class="detail-value" style="color: #1e293b;"><?php echo htmlspecialchars($r['nama_kategori'] ?? '-'); ?></span>

            <span class="detail-label" style="color: #94a3b8; font-size: 0.8rem; font-weight: 600;">Lokasi</span>
            <span class="detail-value" style="color: #1e293b;"><?php echo htmlspecialchars($r['lokasi']); ?></span>

            <span class="detail-label" style="color: #94a3b8; font-size: 0.8rem; font-weight: 600;">Status</span>
            <span class="detail-value"><span class="dash-badge dash-badge-success" style="background: #d1fae5; color: #065f46;">Selesai</span></span>
        </div>

        <div style="margin-bottom: 20px;">
            <span style="color: #94a3b8; font-size: 0.8rem; font-weight: 600; display: block; margin-bottom: 6px;">Keterangan</span>
            <div class="keterangan-box" style="background: #f8fafc; padding: 12px; border-radius: 8px; border: 1px solid #e2e8f0;">
                <?php echo nl2br(htmlspecialchars($r['keterangan'])); ?>
            </div>
        </div>

        <?php if (!empty($r['gambar'])): ?>
            <div style="margin-bottom: 20px;">
                <span style="color: #94a3b8; font-size: 0.8rem; font-weight: 600; display: block; margin-bottom: 6px;">Gambar</span>
                <img src="../asset/uploads/<?php echo htmlspecialchars($r['gambar']); ?>" 
                     alt="gambar" 
                     style="max-width: 100%; border-radius: 8px; border: 1px solid #e2e8f0;">
            </div>
        <?php endif; ?>

        <hr style="margin: 0 0 16px; border: 0; border-top: 1px solid #e2e8f0;">

        <h4 style="margin: 0 0 12px; font-size: 0.9rem; color: #475569;">Tanggapan Admin</h4>
        
        <?php if (empty($feedbacks)): ?>
            <p class="text-small" style="color: #94a3b8; font-style: italic;">Belum ada tanggapan dari admin.</p>
        <?php else: ?>
            <ul style="list-style: none; padding: 0; margin: 0; display: flex; flex-direction: column; gap: 10px;">
                <?php foreach ($feedbacks as $f): ?>
                    <li style="background: #f8fafc; padding: 14px; border-radius: 8px; border: 1px solid #e2e8f0;">
                        <div style="display: flex; justify-content: space-between; flex-wrap: wrap; gap: 4px; margin-bottom: 8px;">
                            <strong style="color: #1e293b;"><?php echo htmlspecialchars($f['nama_admin'] ?? 'Admin'); ?></strong>
                            <span class="text-small" style="color: #94a3b8;"><?php echo htmlspecialchars($f['tanggal']); ?></span>
                        </div>
                        <div style="color: #334155; font-size: 0.875rem; line-height: 1.6;">
                            <?php echo nl2br(htmlspecialchars($f['tanggapan'])); ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</div>
<?php endforeach; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // Buka modal
    document.querySelectorAll('.detail-btn').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            var modal = document.getElementById('modal-' + btn.getAttribute('data-id'));
            if (modal) { 
                modal.style.display = 'flex'; 
                document.body.style.overflow = 'hidden'; 
            }
        });
    });

    // Tutup via tombol ×
    document.querySelectorAll('.dash-modal-close').forEach(function (b) {
        b.addEventListener('click', function () {
            var modal = document.getElementById('modal-' + b.getAttribute('data-id'));
            if (modal) { 
                modal.style.display = 'none'; 
                document.body.style.overflow = ''; 
            }
        });
    });

    // Tutup via klik backdrop
    document.querySelectorAll('.dash-modal-overlay').forEach(function (m) {
        m.addEventListener('click', function (e) {
            if (e.target === m) { 
                m.style.display = 'none'; 
                document.body.style.overflow = ''; 
            }
        });
    });

    // Tutup via Escape
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            document.querySelectorAll('.dash-modal-overlay').forEach(function (m) {
                m.style.display = 'none';
            });
            document.body.style.overflow = '';
        }
    });
});
</script>
<!-- SweetAlert2 JS -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</body>
</html>