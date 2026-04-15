<?php
session_start();
require_once __DIR__ . '/../koneksi.php';

// hanya admin
if (empty($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'admin') {
    header('Location: login.php');
    exit;
}

$pdo = getPDO();

// Menyiapkan variabel peringatan/sukses untuk sistem Toasts
$errors = '';
$success = '';

// Handle Edit Kategori
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit') {
    $id = (int) $_POST['id_kategori'];
    $nama = trim($_POST['nama_kategori']);
    if ($nama !== '') {
        try {
            $stmt = $pdo->prepare('UPDATE kategori SET nama_kategori = :nama WHERE id_kategori = :id');
            $stmt->execute([':nama' => $nama, ':id' => $id]);
            $success = 'Nama kategori berhasil diperbarui.';
        } catch (Exception $e) {
            error_log('Update kategori error: ' . $e->getMessage());
            $errors = 'Gagal memperbarui kategori.';
        }
    } else {
        $errors = 'Nama kategori tidak boleh kosong.';
    }
}

// Handle Tambah Kategori
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['action'])) {
    $nama = trim($_POST['nama_kategori'] ?? '');
    if ($nama === '') {
        $errors = 'Nama kategori kosong.';
    } else {
        try {
            $stmt = $pdo->prepare('INSERT INTO kategori (nama_kategori) VALUES (:nama)');
            $stmt->execute([':nama' => $nama]);
            $success = 'Kategori baru berhasil ditambahkan.';
        } catch (Exception $e) {
            error_log('Insert kategori error: ' . $e->getMessage());
            $errors = 'Gagal menambahkan kategori baru.';
        }
    }
}

// Handle Delete Kategori
if (isset($_GET['delete']) && ctype_digit($_GET['delete'])) {
    $deleteId = (int) $_GET['delete'];
    try {
        // Cek apakah kategori sedang digunakan di aspirasi
        $checkStmt = $pdo->prepare('SELECT COUNT(*) FROM aspirasi WHERE id_kategori = :id');
        $checkStmt->execute([':id' => $deleteId]);
        $usedCount = (int) $checkStmt->fetchColumn();
        
        if ($usedCount > 0) {
            $errors = 'Kategori tidak dapat dihapus karena sedang digunakan di ' . $usedCount . ' pengaduan.';
        } else {
            $stmt = $pdo->prepare('DELETE FROM kategori WHERE id_kategori = :id');
            $stmt->execute([':id' => $deleteId]);
            $success = 'Kategori berhasil dihapus.';
        }
    } catch (Exception $e) {
        error_log('Delete kategori error: ' . $e->getMessage());
        $errors = 'Gagal menghapus kategori. Mungkin kategori sedang dipakai di pengaduan.';
    }
}

// Ambil semua kategori
$categories = [];
try {
    $categories = $pdo->query('SELECT id_kategori, nama_kategori FROM kategori ORDER BY id_kategori')->fetchAll();
} catch (Exception $e) {
    $errors = 'Gagal mengambil data kategori.';
}

// Ambil nama admin
$stmtAdmin = $pdo->prepare("SELECT nama_admin FROM admin WHERE id_admin = :id");
$stmtAdmin->execute([':id' => $_SESSION['user_id']]);
$adminData = $stmtAdmin->fetch();
$nama_admin = htmlspecialchars($adminData['nama_admin'] ?? ($_SESSION['username'] ?? 'Admin'));
?>
<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Kelola Kategori</title>
    <link rel="stylesheet" href="../asset/css/style.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
</head>

<body>
    <div class="dash-layout">
        <?php include __DIR__ . '/admin_sidebar.php'; ?>
        <div class="dash-content">
            <header class="dash-topbar">
                <div style="font-weight:700">Halo, <?php echo $nama_admin; ?></div>
            </header>
            <div class="dash-container">
                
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

                <div class="dash-card">
                    <h2>Kelola Kategori</h2>
                    <p class="text-small" style="color:#64748b; margin-bottom: 20px;">Daftar klasifikasi pengaduan.</p>
                    
                    <form method="post" action="kategori.php" class="dash-form-inline">
                        <input type="text" name="nama_kategori" class="dash-input" placeholder="Nama kategori baru" required>
                        <button type="submit" class="dash-btn">Tambah</button>
                    </form>

                    <h3>Daftar Kategori</h3>
                    <div class="table-responsive">
                    <table class="dash-table">
                        <thead>
                            <tr>
                                <th style="width: 50px;">ID</th>
                                <th>Nama Kategori</th>
                                <th style="width: 150px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($categories)): ?>
                                <tr>
                                    <td colspan="3" class="text-small" style="padding:20px; text-align:center; color:#94a3b8;">
                                        Belum ada kategori. Silakan tambahkan kategori baru.
                                    </td>
                                </tr>
                            <?php else: foreach ($categories as $c): ?>
                                <tr>
                                    <td><?php echo $c['id_kategori']; ?></td>
                                    <td><?php echo htmlspecialchars($c['nama_kategori']); ?></td>
                                    <td>
                                        <div class="table-actions">
                                            <a href="#" class="edit-btn dash-btn dash-btn-secondary table-btn"
                                                data-id="<?php echo $c['id_kategori']; ?>"
                                                data-name="<?php echo htmlspecialchars($c['nama_kategori']); ?>">Edit</a>
                                            <a href="javascript:void(0)" class="delete-btn dash-btn dash-btn-danger table-btn"
                                                data-id="<?php echo $c['id_kategori']; ?>"
                                                data-name="<?php echo htmlspecialchars($c['nama_kategori']); ?>">Hapus</a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Modal -->
    <div class="dash-modal-overlay" id="edit-modal" style="display:none;">
        <div class="dash-modal" style="max-width: 400px;">
            <button class="dash-modal-close" type="button"
                onclick="document.getElementById('edit-modal').style.display='none'">×</button>
            <h3 style="margin-top:0;">Edit Kategori</h3>
            <form method="post" action="kategori.php">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id_kategori" id="edit-id" value="">
                <div style="margin-bottom: 15px;">
                    <label for="edit-nama">Nama Kategori</label>
                    <input type="text" name="nama_kategori" id="edit-nama" class="dash-input" style="width:100%" required>
                </div>
                <div style="text-align:right;">
                    <button type="submit" class="dash-btn">Simpan Perubahan</button>
                    <button type="button" class="dash-btn dash-btn-secondary"
                        onclick="document.getElementById('edit-modal').style.display='none'">Batal</button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        // Modal Edit
        document.querySelectorAll('.edit-btn').forEach(function (btn) {
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                document.getElementById('edit-id').value = btn.getAttribute('data-id');
                document.getElementById('edit-nama').value = btn.getAttribute('data-name');
                document.getElementById('edit-modal').style.display = 'flex';
            });
        });

        // SweetAlert untuk Hapus
        document.querySelectorAll('.delete-btn').forEach(function (el) {
            el.addEventListener('click', function (e) {
                e.preventDefault();
                var id = this.dataset.id;
                var name = this.dataset.name;
                var url = 'kategori.php?delete=' + id;

                Swal.fire({
                    title: 'Hapus Kategori?',
                    text: 'Hapus kategori "' + name + '"? Pengaduan terkait mungkin akan kehilangan kategori.',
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
        var modal = document.getElementById('edit-modal');
        if (modal) {
            modal.addEventListener('click', function (e) {
                if (e.target === modal) {
                    modal.style.display = 'none';
                }
            });
        }
    });
    </script>
</body>

</html>