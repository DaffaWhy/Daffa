<?php
$nama_sidebar_siswa = $_SESSION['username'] ?? 'Siswa';
if (!empty($_SESSION['user_id']) && function_exists('getPDO')) {
    try {
        $pdo_sb = getPDO();
        $stmt_sb = $pdo_sb->prepare("SELECT nama_Siswa FROM siswa WHERE nis = :nis");
        $stmt_sb->execute([':nis' => $_SESSION['user_id']]);
        $res_sb = $stmt_sb->fetch();
        if ($res_sb && !empty($res_sb['nama_Siswa'])) {
            $nama_sidebar_siswa = $res_sb['nama_Siswa'];
        }
    } catch (Exception $e) {}
}

$current = basename($_SERVER['PHP_SELF']);
?>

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
            <div class="dash-sidebar-title" style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="<?php echo htmlspecialchars($nama_sidebar_siswa); ?>">
                <?php echo htmlspecialchars($nama_sidebar_siswa); ?>
            </div>
        </div>

        <nav class="sidebar-nav">
            <a href="siswa_dashboard.php" class="dash-nav-link <?php echo $current === 'siswa_dashboard.php' ? 'active' : ''; ?>">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect x="3" y="3" width="7" height="7"/>
                    <rect x="14" y="3" width="7" height="7"/>
                    <rect x="3" y="14" width="7" height="7"/>
                    <rect x="14" y="14" width="7" height="7"/>
                </svg>
                Beranda
            </a>
            <a href="pengaduan.php" class="dash-nav-link <?php echo $current === 'pengaduan.php' ? 'active' : ''; ?>">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                    <polyline points="14 2 14 8 20 8"/>
                    <line x1="16" y1="13" x2="8" y2="13"/>
                    <line x1="16" y1="17" x2="8" y2="17"/>
                </svg>
                Buat Pengaduan
            </a>
            <a href="riwayat.php" class="dash-nav-link <?php echo $current === 'riwayat.php' ? 'active' : ''; ?>">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="10"/>
                    <polyline points="12 6 12 12 16 14"/>
                </svg>
                Riwayat
            </a>
        </nav>

        <div class="sidebar-footer">
            <a href="../admin/admin.php?action=logout" class="dash-nav-link logout-link action-confirm"
               data-title="Keluar?" 
               data-text="Apakah Anda yakin ingin keluar dari akun ini?"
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
            document.body.style.overflow = '';
        }
    });

    document.addEventListener('DOMContentLoaded', function() {
        // Validasi Action Confirm untuk Siswa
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
                } else {
                    if (confirm(text)) {
                        window.location.href = url;
                    }
                }
            });
        });
    });
})();
</script>