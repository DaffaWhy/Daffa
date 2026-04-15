<?php
session_start();
require_once __DIR__ . '/../koneksi.php';

// Pastikan hanya siswa yang bisa akses (atau validasi role)
// Jika user_role tidak ada atau bukan siswa, mungkin redirect atau handle error, 
// tapi di sini kita asumsi siswa sudah login berdasarkan flow.
// Kita akan ambil NIS dari session jika ada.
$nis_session = isset($_SESSION['user_id']) && ($_SESSION['user_role'] ?? '') === 'siswa' ? $_SESSION['user_id'] : 0;

$errors = '';
$success = '';

try {
    $pdo = getPDO();
    $cats = $pdo->query('SELECT id_kategori, nama_kategori FROM kategori ORDER BY nama_kategori')->fetchAll();
} catch (Exception $e) {
    $cats = [];
}

// Tanggal fixed = hari ini
$today = date('Y-m-d');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Jika siswa login, gunakan NIS dari session demi keamanan dan otomatisasi
    // Jika bukan (misal admin input manual?), baru ambil dari POST
    if (!empty($nis_session)) {
        $nis = $nis_session;
    } else {
        $nis = trim($_POST['nis'] ?? '');
    }

    $id_kategori = (int) ($_POST['id_kategori'] ?? 0);
    $tanggal = $today; // Gunakan tanggal hari ini, bukan dari POST
    $lokasi = trim($_POST['lokasi'] ?? '');
    $keterangan = trim($_POST['keterangan'] ?? '');

    if (empty($nis) || $id_kategori <= 0 || $lokasi === '' || $keterangan === '') {
        $errors = 'Lengkapi semua field.';
    } else {
        try {
            // handle optional image upload
            $gambar = null;
            if (!empty($_FILES['gambar']) && $_FILES['gambar']['error'] !== UPLOAD_ERR_NO_FILE) {
                $f = $_FILES['gambar'];
                if ($f['error'] === UPLOAD_ERR_OK) {
                    $allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                    $mime = @mime_content_type($f['tmp_name']);
                    if (in_array($mime, $allowed)) {
                        $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
                        // handle .jpeg to .jpg etc, but we can just use the natural extension
                        $name = 'img_' . time() . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
                        $uploadsDir = __DIR__ . '/../asset/uploads/';
                        if (!is_dir($uploadsDir)) {
                            mkdir($uploadsDir, 0755, true);
                        }
                        $dst = $uploadsDir . $name;
                        if (move_uploaded_file($f['tmp_name'], $dst)) {
                            $gambar = $name;
                        } else {
                            throw new Exception("Gagal menyimpan file gambar di server.");
                        }
                    } else {
                        throw new Exception("Format gambar ($mime) tidak diizinkan. Gunakan JPG, PNG, atau WEBP.");
                    }
                } else {
                    $upload_errors = [
                        UPLOAD_ERR_INI_SIZE => 'Ukuran file gambar melebihi batas server (php.ini).',
                        UPLOAD_ERR_FORM_SIZE => 'Ukuran file gambar terlalu besar.',
                        UPLOAD_ERR_PARTIAL => 'File gambar hanya terupload sebagian.',
                    ];
                    $err_msg = $upload_errors[$f['error']] ?? 'Error sistem saat upload foto (kode: ' . $f['error'] . ').';
                    throw new Exception($err_msg);
                }
            }
            
            $cols = 'nis, id_kategori, tanggal_aspirasi, lokasi, keterangan, status, gambar';
            $placeholders = ':nis, :id_kategori, :tanggal, :lokasi, :keterangan, :status, :gambar';

            $sql = "INSERT INTO aspirasi ($cols) VALUES ($placeholders)";
            $stmt = $pdo->prepare($sql);
            $bind = [
                ':nis' => $nis,
                ':id_kategori' => $id_kategori,
                ':tanggal' => $tanggal,
                ':lokasi' => $lokasi,
                ':keterangan' => $keterangan,
                ':status' => 'diajukan',
                ':gambar' => $gambar !== null ? $gambar : ''
            ];
            $stmt->execute($bind);
            $success = 'Pengaduan berhasil dikirim.';
        } catch (Exception $e) {
            error_log('Insert aspirasi error: ' . $e->getMessage());
            // Show the actual error message to the user if it's from upload or something specific
            $errors = $e->getMessage();
        }
    }
}
?>
<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Form Pengaduan</title>
    <link rel="stylesheet" href="../asset/css/style.css?v=<?php echo time(); ?>">
    <!-- SweetAlert2 CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
</head>

<body>
    <div class="dash-layout">
        <?php include __DIR__ . '/siswa_sidebar.php'; ?>

        <div class="dash-content">
            <div class="dash-container">
                <div class="dash-card" style="max-width:800px; margin:0 auto;">
                    <h2>Form Pengaduan Sarana Sekolah</h2>

                    <form method="post" action="pengaduan.php" enctype="multipart/form-data">
                        <div style="display:grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 15px;">
                            <div>
                                <label for="nis">NIS</label>
                                <!-- Jika NIS ada di session (siswa logged in), tampilkan readonly/disable dan auto-fill -->
                                <?php if (!empty($nis_session)): ?>
                                    <input type="text" id="nis" name="nis" class="dash-input"
                                        style="width:100%; background:#f1f5f9; color:#64748b;"
                                        value="<?php echo htmlspecialchars($nis_session); ?>" readonly>
                                <?php else: ?>
                                    <input type="text" id="nis" name="nis" class="dash-input" style="width:100%" required>
                                <?php endif; ?>
                            </div>
                            <div>
                                <label for="tanggal">Tanggal Pengaduan</label>
                                <input type="text" id="tanggal" name="tanggal" class="dash-input" 
                                    style="width:100%; background:#f1f5f9; color:#64748b;" 
                                    value="<?php echo date('d-m-Y'); ?>" 
                                    readonly disabled>
                                <small style="color:#64748b; display:block; margin-top:4px;"></small>
                            </div>
                        </div>

                        <div style="margin-bottom: 15px;">
                            <label for="id_kategori">Kategori</label>
                            <select id="id_kategori" name="id_kategori" class="dash-select" style="width:100%" required>
                                <option value="">-- Pilih Kategori --</option>
                                <?php foreach ($cats as $c): ?>
                                    <option value="<?php echo $c['id_kategori']; ?>">
                                        <?php echo htmlspecialchars($c['nama_kategori']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div style="margin-bottom: 15px;">
                            <label for="lokasi">Lokasi</label>
                            <input type="text" id="lokasi" name="lokasi" class="dash-input" style="width:100%"
                                placeholder="Contoh: Ruang Kelas X-A" required>
                        </div>

                        <div style="margin-bottom: 15px;">
                            <label for="keterangan">Keterangan</label>
                            <textarea id="keterangan" name="keterangan" class="dash-input" rows="5" style="width:100%"
                                placeholder="Jelaskan detail kerusakan atau keluhan..." required></textarea>
                        </div>

                        <div style="margin-bottom: 20px;">
                            <label for="gambar">Foto (opsional)</label>
                            <input type="file" id="gambar" name="gambar" class="dash-input"
                                style="width:100%; padding: 8px;" accept="image/*">
                            <div class="text-small" style="margin-top:4px;">Format: JPG, PNG, WEBP. Maks 2MB.</div>
                        </div>

                        <div style="text-align:right;">
                            <button type="submit" class="dash-btn" style="padding:12px 24px;">Kirim Pengaduan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- SweetAlert2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        // Notifikasi auto-tutup (jika ada pesan berhasil)
        <?php if ($success): ?>
        Swal.fire({
            toast: true,
            position: 'top-end',
            icon: 'success',
            title: '<?php echo addslashes($success); ?>',
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true
        });
        <?php endif; ?>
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