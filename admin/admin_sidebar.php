<?php
$nama_sidebar = $_SESSION['username'] ?? 'Admin';

if (!empty($_SESSION['user_id']) && function_exists('getPDO')) {
    try {
        $pdo_sb = getPDO();
        $stmt_sb = $pdo_sb->prepare("SELECT nama_admin FROM admin WHERE id_admin = :id");
        $stmt_sb->execute([':id' => $_SESSION['user_id']]);
        $res_sb = $stmt_sb->fetch();
        if ($res_sb && !empty($res_sb['nama_admin'])) {
            $nama_sidebar = $res_sb['nama_admin'];
        }
    } catch (Exception $e) {}
}

$current = basename($_SERVER['PHP_SELF']);
?>

<!-- SweetAlert2 CSS & JS (Centralized) -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<!-- Tombol hamburger (mobile) -->
<button class="sidebar-toggle" id="sidebarToggle" aria-label="Toggle menu">
    <span></span>
    <span></span>
    <span></span>
</button>

<!-- Overlay backdrop (mobile) -->
<div class="sidebar-backdrop" id="sidebarBackdrop"></div>

<aside class="dash-sidebar" id="dashSidebar">
    <div class="sidebar-inner">
        <div class="sidebar-header">
            <div class="dash-sidebar-title" style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="<?php echo htmlspecialchars($nama_sidebar); ?>">
                <?php echo htmlspecialchars($nama_sidebar); ?>
            </div>
        </div>

        <nav class="sidebar-nav">
            <a href="admin.php" class="dash-nav-link <?php echo $current === 'admin.php' ? 'active' : ''; ?>">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect x="3" y="3" width="7" height="7"/>
                    <rect x="14" y="3" width="7" height="7"/>
                    <rect x="3" y="14" width="7" height="7"/>
                    <rect x="14" y="14" width="7" height="7"/>
                </svg>
                Beranda
            </a>
            <a href="pengaduanadmin.php" class="dash-nav-link <?php echo $current === 'pengaduanadmin.php' ? 'active' : ''; ?>">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                    <polyline points="14 2 14 8 20 8"/>
                    <line x1="16" y1="13" x2="8" y2="13"/>
                    <line x1="16" y1="17" x2="8" y2="17"/>
                </svg>
                Pengaduan
            </a>
            <a href="kategori.php" class="dash-nav-link <?php echo $current === 'kategori.php' ? 'active' : ''; ?>">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M4 6h16M4 10h16M4 14h8M4 18h8"/>
                </svg>
                Kategori
            </a>
            <a href="manajemen_siswa.php" class="dash-nav-link <?php echo $current === 'manajemen_siswa.php' ? 'active' : ''; ?>">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                    <circle cx="9" cy="7" r="4"/>
                    <path d="M23 21v-2a4 4 0 0 0-3-3.87"/>
                    <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                </svg>
                Manajemen Siswa
            </a>
            <a href="pengaduan_history.php" class="dash-nav-link <?php echo $current === 'pengaduan_history.php' ? 'active' : ''; ?>">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="10"/>
                    <polyline points="12 6 12 12 16 14"/>
                </svg>
                Riwayat
            </a>
            <a href="recap.php" class="dash-nav-link <?php echo $current === 'recap.php' ? 'active' : ''; ?>">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M18 20V10M12 20V4M6 20v-6"/>
                </svg>
                Rekap Kinerja
            </a>
        </nav>

        <div class="sidebar-footer">
            <a href="admin.php?action=logout" class="dash-nav-link logout-link action-confirm"
               data-title="Keluar?" 
               data-text="Apakah Anda yakin ingin keluar dari akun admin ini?"
               data-icon="warning" 
               data-confirm="Ya, Keluar!" 
               data-color="#ef4444">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                    <polyline points="16 17 21 12 16 7"/>
                    <line x1="21" y1="12" x2="9" y2="12"/>
                </svg>
                Keluar
            </a>
        </div>
    </div>
</aside>



<script>
(function () {
    var toggle   = document.getElementById('sidebarToggle');
    var sidebar  = document.getElementById('dashSidebar');
    var backdrop = document.getElementById('sidebarBackdrop');

    function openSidebar() {
        sidebar.classList.add('open');
        toggle.classList.add('open');
        backdrop.classList.add('visible');
        document.body.style.overflow = 'hidden';
    }

    function closeSidebar() {
        sidebar.classList.remove('open');
        toggle.classList.remove('open');
        backdrop.classList.remove('visible');
        document.body.style.overflow = '';
    }

    if (toggle) {
        toggle.addEventListener('click', function () {
            sidebar.classList.contains('open') ? closeSidebar() : openSidebar();
        });
    }

    if (backdrop) {
        backdrop.addEventListener('click', closeSidebar);
    }

    if (sidebar) {
        sidebar.querySelectorAll('.dash-nav-link').forEach(function (link) {
            link.addEventListener('click', function () {
                if (window.innerWidth <= 768) {
                    setTimeout(closeSidebar, 150);
                }
            });
        });
    }

    window.addEventListener('resize', function () {
        if (window.innerWidth > 768) {
            closeSidebar();
            document.body.style.overflow = ''; // Mengembalikan batas gulir (scroll) ketika bukan mobile.
        }
    });

    // Validasi Action Confirm untuk Admin
    document.querySelectorAll('.action-confirm').forEach(function(el) {
        el.addEventListener('click', function(e) {
            e.preventDefault();
            var url = this.getAttribute('href');
            var title = this.getAttribute('data-title');
            var text = this.getAttribute('data-text');
            var icon = this.getAttribute('data-icon');
            var confirmText = this.getAttribute('data-confirm');
            var confirmColor = this.getAttribute('data-color') || '#ef4444';

            if (typeof Swal !== 'undefined') {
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
            }
        });
    });

    // --- Global Notification Handler for Toasts ---
    document.addEventListener('DOMContentLoaded', function () {
        const urlParams = new URLSearchParams(window.location.search);
        
        const Toast = Swal.mixin({
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true,
            didOpen: (toast) => {
                toast.addEventListener('mouseenter', Swal.stopTimer);
                toast.addEventListener('mouseleave', Swal.resumeTimer);
            }
        });

        // Parameters to trigger success toast
        const successParams = [
            'success', 'success_start', 'success_complete', 
            'success_reply', 'deleted', 'updated'
        ];
        
        let hasSuccess = false;
        successParams.forEach(param => { if(urlParams.has(param)) hasSuccess = true; });

        if (hasSuccess) {
            Toast.fire({
                icon: 'success',
                title: 'Operasi berhasil dilakukan.'
            });
        }

        if (urlParams.has('errors') || urlParams.has('error')) {
            Toast.fire({
                icon: 'error',
                title: 'Terjadi kesalahan sistem.'
            });
        }
    });
})();
</script>