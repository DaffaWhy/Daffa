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
$success = '';

// --- TAMBAH SISWA ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'tambah') {
    $nis        = trim($_POST['nis'] ?? '');
    $nama       = trim($_POST['nama_Siswa'] ?? '');
    $kelas      = trim($_POST['kelas'] ?? '');
    $password   = $_POST['password'] ?? '';

    if ($nis === '' || $nama === '' || $kelas === '' || $password === '') {
        $errors = 'Semua field harus diisi.';
    } elseif (!ctype_digit($nis)) {
        $errors = 'NIS harus berupa angka.';
    } else {
        try {
            // Cek duplikat NIS
            $chk = $pdo->prepare('SELECT nis FROM siswa WHERE nis = :nis LIMIT 1');
            $chk->execute([':nis' => $nis]);
            if ($chk->fetch()) {
                $errors = 'NIS sudah terdaftar.';
            } else {
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare('INSERT INTO siswa (nis, nama_Siswa, kelas, password) VALUES (:nis, :nama, :kelas, :password)');
                $stmt->execute([':nis' => $nis, ':nama' => $nama, ':kelas' => $kelas, ':password' => $hashed]);
                $success = 'Siswa berhasil ditambahkan.';
            }
        } catch (Exception $e) {
            error_log('Tambah siswa error: ' . $e->getMessage());
            $errors = 'Gagal menambahkan siswa.';
        }
    }
}

// --- EDIT SISWA ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'edit') {
    $nis        = trim($_POST['nis'] ?? '');
    $nama       = trim($_POST['nama_Siswa'] ?? '');
    $kelas      = trim($_POST['kelas'] ?? '');
    $password   = $_POST['password'] ?? '';

    if ($nis === '' || $nama === '' || $kelas === '') {
        $errors = 'NIS, nama, dan kelas tidak boleh kosong.';
    } else {
        try {
            if ($password !== '') {
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare('UPDATE siswa SET nama_Siswa = :nama, kelas = :kelas, password = :password WHERE nis = :nis');
                $stmt->execute([':nama' => $nama, ':kelas' => $kelas, ':password' => $hashed, ':nis' => $nis]);
            } else {
                $stmt = $pdo->prepare('UPDATE siswa SET nama_Siswa = :nama, kelas = :kelas WHERE nis = :nis');
                $stmt->execute([':nama' => $nama, ':kelas' => $kelas, ':nis' => $nis]);
            }
            $success = 'Data siswa berhasil diperbarui.';
        } catch (Exception $e) {
            error_log('Edit siswa error: ' . $e->getMessage());
            $errors = 'Gagal memperbarui data siswa.';
        }
    }
}

// --- HAPUS SISWA ---
if (isset($_GET['delete']) && ctype_digit($_GET['delete'])) {
    $delNis = $_GET['delete'];
    try {
        // Hapus umpan balik terkait aspirasi siswa ini dulu
        $aspIds = $pdo->prepare('SELECT id_aspirasi FROM aspirasi WHERE nis = :nis');
        $aspIds->execute([':nis' => $delNis]);
        foreach ($aspIds->fetchAll() as $row) {
            $pdo->prepare('DELETE FROM umpan_balik WHERE id_aspirasi = :id')->execute([':id' => $row['id_aspirasi']]);
        }
        // Hapus aspirasi
        $pdo->prepare('DELETE FROM aspirasi WHERE nis = :nis')->execute([':nis' => $delNis]);
        // Hapus siswa
        $pdo->prepare('DELETE FROM siswa WHERE nis = :nis')->execute([':nis' => $delNis]);
        
        // Redirect dengan parameter yang benar
        $redirect = 'manajemen_siswa.php?deleted=1';
        if (!empty($_GET['q'])) {
            $redirect .= '&q=' . urlencode($_GET['q']);
        }
        if (!empty($_GET['page']) && is_numeric($_GET['page'])) {
            $redirect .= '&page=' . (int)$_GET['page'];
        }
        header('Location: ' . $redirect);
        exit;
    } catch (Exception $e) {
        error_log('Hapus siswa error: ' . $e->getMessage());
        $errors = 'Gagal menghapus siswa.';
    }
}

if (isset($_GET['deleted'])) {
    $success = 'Siswa berhasil dihapus.';
}

// --- PAGINATION & SEARCH ---
$search = trim($_GET['q'] ?? '');
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;
$offset = ($page - 1) * $perPage;

$params = [];
$where = '';

if ($search !== '') {
    $where = 'WHERE nis LIKE :q OR nama_Siswa LIKE :q2 OR kelas LIKE :q3';
    $params = [':q' => "%$search%", ':q2' => "%$search%", ':q3' => "%$search%"];
}

// Menghitung total data siswa
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM siswa $where");
$countStmt->execute($params);
$totalRows = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalRows / $perPage));
if ($page > $totalPages) $page = $totalPages;
$offset = ($page - 1) * $perPage;

// Mengambil rentang data siswa
$sql = "SELECT nis, nama_Siswa, kelas FROM siswa $where ORDER BY nama_Siswa ASC LIMIT :limit OFFSET :offset";
$stmt = $pdo->prepare($sql);
foreach ($params as $key => $val) {
    $stmt->bindValue($key, $val);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$siswas = $stmt->fetchAll();

// Membuat URL kueri dinamis untuk navigasi
$qBase = http_build_query(array_filter(['q' => $search]));
$qBase = $qBase ? $qBase . '&' : '';

// Ambil nama admin
$stmtAdmin = $pdo->prepare("SELECT nama_admin FROM admin WHERE id_admin = :id");
$stmtAdmin->execute([':id' => $_SESSION['user_id']]);
$adminData  = $stmtAdmin->fetch();
$nama_admin = htmlspecialchars($adminData['nama_admin'] ?? ($_SESSION['username'] ?? 'Admin'));
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Manajemen Siswa</title>
    <link rel="stylesheet" href="../asset/css/style.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <style>
    /* ===== PAGINATION STYLES ===== */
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

    /* Responsive */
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
        .dash-form-inline .dash-input {
            width: 100% !important;
        }
        .dash-card[style*="padding:0"] { overflow-x: auto !important; }
        .dash-table { min-width: 600px; }
        .pagination {
            flex-direction: column;
            align-items: center;
        }
    }
    @media (max-width: 480px) {
        .dash-table td, .dash-table th { padding: 8px 6px !important; font-size: 0.75rem !important; }
        .page-btn { min-width: 32px; height: 32px; padding: 0 6px; font-size: 0.75rem; }
        .pagination-info { font-size: 0.7rem; }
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

            <!-- Header -->
            <div class="dash-card" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
                <div>
                    <h2 style="margin:0">Manajemen Akun Siswa</h2>
                    <p class="text-small">Kelola akun siswa yang dapat login ke sistem</p>
                </div>
                <button class="dash-btn" onclick="document.getElementById('modal-tambah').style.display='flex'">
                    + Tambah Siswa
                </button>
            </div>

            <!-- Notifikasi -->
            <?php if ($errors): ?>
                <div class="dash-badge dash-badge-warn" style="display:block; margin-bottom:16px; font-weight:normal; text-transform:none; padding:12px 16px;">
                    <?php echo htmlspecialchars($errors); ?>
                </div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="dash-badge dash-badge-success" style="display:block; margin-bottom:16px; font-weight:normal; text-transform:none; padding:12px 16px;">
                    <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>

            <!-- Search -->
            <div class="dash-card" style="padding:16px;">
                <form method="get" class="dash-form-inline" style="margin:0;">
                    <input type="text" name="q" class="dash-input" placeholder="Cari NIS, nama, atau kelas..."
                           value="<?php echo htmlspecialchars($search); ?>" style="flex:1; min-width:200px;">
                    <button type="submit" class="dash-btn">Cari</button>
                    <?php if ($search): ?>
                        <a href="manajemen_siswa.php" class="dash-btn dash-btn-secondary">Atur Ulang</a>
                    <?php endif; ?>
                </form>
            </div>

            <!-- Tabel -->
            <div class="dash-card" style="padding:0; overflow:hidden;">
                <!-- Summary -->
                <div style="padding: 12px 20px; border-bottom: 1px solid #e2e8f0;">
                    <span class="text-small" style="color:#64748b;">
                        Menampilkan <strong><?php echo count($siswas); ?></strong> dari
                        <strong><?php echo $totalRows; ?></strong> siswa
                        <?php if ($search): ?>
                            &mdash; <em>hasil pencarian: <?php echo htmlspecialchars($search); ?></em>
                        <?php endif; ?>
                    </span>
                </div>

                <div class="table-responsive">
                <table class="dash-table">
                    <thead>
                        <tr>
                            <th>NIS</th>
                            <th>Nama Siswa</th>
                            <th>Kelas</th>
                            <th style="width:160px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($siswas)): ?>
                            <tr><td colspan="4" class="text-small" style="padding:20px; text-align:center; color:#94a3b8;">
                                <?php echo $search ? 'Tidak ada hasil pencarian untuk "' . htmlspecialchars($search) . '".' : 'Belum ada siswa terdaftar.'; ?>
                            </td></tr>
                        <?php else: foreach ($siswas as $s): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($s['nis']); ?></td>
                                <td style="font-weight:600;"><?php echo htmlspecialchars($s['nama_Siswa']); ?></td>
                                <td><?php echo htmlspecialchars($s['kelas']); ?></td>
                                <td>
                                    <div class="table-actions">
                                        <a href="#" class="edit-btn dash-btn dash-btn-secondary table-btn"
                                           data-nis="<?php echo htmlspecialchars($s['nis']); ?>"
                                           data-nama="<?php echo htmlspecialchars($s['nama_Siswa']); ?>"
                                           data-kelas="<?php echo htmlspecialchars($s['kelas']); ?>">Edit</a>
                                        <a href="javascript:void(0)" class="delete-btn dash-btn dash-btn-danger table-btn"
                                           data-nis="<?php echo htmlspecialchars($s['nis']); ?>"
                                           data-nama="<?php echo htmlspecialchars($s['nama_Siswa']); ?>"
                                           data-search="<?php echo htmlspecialchars($search); ?>"
                                           data-page="<?php echo $page; ?>">Hapus</a>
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
                        <?php if ($page > 1): ?>
                            <a href="?<?php echo $qBase; ?>page=1" class="page-btn" title="Halaman pertama">&laquo;</a>
                            <a href="?<?php echo $qBase; ?>page=<?php echo $page - 1; ?>" class="page-btn">&lsaquo;</a>
                        <?php else: ?>
                            <span class="page-btn disabled">&laquo;</span>
                            <span class="page-btn disabled">&lsaquo;</span>
                        <?php endif; ?>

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

        </div><!-- /dash-container -->
    </div><!-- /dash-content -->
</div><!-- /dash-layout -->

<!-- ===== MODAL TAMBAH ===== -->
<div class="dash-modal-overlay" id="modal-tambah" style="display:none;">
    <div class="dash-modal" style="max-width:480px;">
        <button class="dash-modal-close" type="button"
                onclick="document.getElementById('modal-tambah').style.display='none'">×</button>
        <h3 style="margin-top:0;">Tambah Akun Siswa</h3>
        <form method="post" action="manajemen_siswa.php">
            <input type="hidden" name="action" value="tambah">
            <div style="margin-bottom:14px;">
                <label>NIS</label>
                <input type="text" name="nis" class="dash-input" style="width:100%;"
                       placeholder="Contoh: 233040122" required>
            </div>
            <div style="margin-bottom:14px;">
                <label>Nama Lengkap</label>
                <input type="text" name="nama_Siswa" class="dash-input" style="width:100%;"
                       placeholder="Nama lengkap siswa" required>
            </div>
            <div style="margin-bottom:14px;">
                <label>Kelas</label>
                <input type="text" name="kelas" class="dash-input" style="width:100%;"
                       placeholder="Contoh: XII RPL 1" required>
            </div>
            <div style="margin-bottom:20px;">
                <label>Password</label>
                <input type="password" name="password" class="dash-input" style="width:100%;"
                       placeholder="Buat password untuk siswa" required>
            </div>
            <div style="text-align:right; display:flex; gap:8px; justify-content:flex-end;">
                <button type="submit" class="dash-btn">Simpan</button>
                <button type="button" class="dash-btn dash-btn-secondary"
                        onclick="document.getElementById('modal-tambah').style.display='none'">Batal</button>
            </div>
        </form>
    </div>
</div>

<!-- ===== MODAL EDIT ===== -->
<div class="dash-modal-overlay" id="modal-edit" style="display:none;">
    <div class="dash-modal" style="max-width:480px;">
        <button class="dash-modal-close" type="button"
                onclick="document.getElementById('modal-edit').style.display='none'">×</button>
        <h3 style="margin-top:0;">Edit Akun Siswa</h3>
        <form method="post" action="manajemen_siswa.php">
            <input type="hidden" name="action" value="edit">
            <div style="margin-bottom:14px;">
                <label>NIS</label>
                <input type="text" name="nis" id="edit-nis" class="dash-input" style="width:100%; background:#f1f5f9; color:#64748b;" readonly>
            </div>
            <div style="margin-bottom:14px;">
                <label>Nama Lengkap</label>
                <input type="text" name="nama_Siswa" id="edit-nama" class="dash-input" style="width:100%;" required>
            </div>
            <div style="margin-bottom:14px;">
                <label>Kelas</label>
                <input type="text" name="kelas" id="edit-kelas" class="dash-input" style="width:100%;" required>
            </div>
            <div style="margin-bottom:20px;">
                <label>Password Baru <span class="text-small">(kosongkan jika tidak ingin ganti)</span></label>
                <input type="password" name="password" class="dash-input" style="width:100%;"
                       placeholder="Isi jika ingin ganti password">
            </div>
            <div style="text-align:right; display:flex; gap:8px; justify-content:flex-end;">
                <button type="submit" class="dash-btn">Simpan Perubahan</button>
                <button type="button" class="dash-btn dash-btn-secondary"
                        onclick="document.getElementById('modal-edit').style.display='none'">Batal</button>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    // Buka modal edit
    document.querySelectorAll('.edit-btn').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            document.getElementById('edit-nis').value   = btn.dataset.nis;
            document.getElementById('edit-nama').value  = btn.dataset.nama;
            document.getElementById('edit-kelas').value = btn.dataset.kelas;
            document.getElementById('modal-edit').style.display = 'flex';
        });
    });

    // SweetAlert untuk hapus (fix bug)
    document.querySelectorAll('.delete-btn').forEach(function (el) {
        el.addEventListener('click', function (e) {
            e.preventDefault();
            var nis = this.dataset.nis;
            var nama = this.dataset.nama;
            var search = this.dataset.search;
            var page = this.dataset.page;
            var url = 'manajemen_siswa.php?delete=' + nis;
            if (search) url += '&q=' + encodeURIComponent(search);
            if (page) url += '&page=' + page;

            Swal.fire({
                title: 'Hapus Siswa?',
                text: 'Hapus siswa ' + nama + ' beserta semua pengaduannya? Tindakan ini tidak dapat dibatalkan!',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Ya, Hapus!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = url;
                }
            });
        });
    });

    // Tutup modal saat klik overlay
    document.querySelectorAll('.dash-modal-overlay').forEach(function (m) {
        m.addEventListener('click', function (e) {
            if (e.target === m) m.style.display = 'none';
        });
    });
});
</script>
</body>
</html>