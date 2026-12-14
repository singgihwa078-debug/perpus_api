<nav class="navbar navbar-expand-lg navbar-dark navbar-perpus sticky-top py-2.5">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2 fw-bold" href="<?= BASE_URL ?>/index.php">
            <span class="bg-primary text-white rounded-3 d-inline-flex align-items-center justify-content-center" style="width:36px;height:36px;">
                <i class="bi bi-book-half"></i>
            </span>
            <span>PERPUS<span class="text-info">API</span></span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#topNavbar">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="topNavbar">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-3 gap-lg-1">
                <li class="nav-item">
                    <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'index.php' ? 'active fw-semibold' : '' ?>" href="<?= BASE_URL ?>/index.php">
                        <i class="bi bi-speedometer2 me-1"></i>Dashboard &amp; Data Buku
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'tambah_buku.php' ? 'active fw-semibold' : '' ?>" href="<?= BASE_URL ?>/tambah_buku.php">
                        <i class="bi bi-plus-circle me-1"></i>Tambah Buku
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?= BASE_URL ?>/data_json.php" target="_blank">
                        <i class="bi bi-filetype-json me-1"></i>Endpoint JSON
                    </a>
                </li>
            </ul>
            <div class="d-flex align-items-center gap-3">
                <span class="text-white-50 small d-none d-md-inline">
                    <i class="bi bi-person-circle text-info me-1"></i><?= e($_SESSION['admin_nama'] ?? 'Admin') ?>
                </span>
                <a href="<?= BASE_URL ?>/logout.php" class="btn btn-outline-light btn-sm px-3" onclick="return confirm('Yakin ingin keluar dari sistem?');">
                    <i class="bi bi-box-arrow-right me-1"></i>Logout
                </a>
            </div>
        </div>
    </div>
</nav>

<?php if ($flash): ?>
<div class="container mt-3">
    <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show shadow-sm" role="alert">
        <?= e($flash['message']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
</div>
<?php endif; ?>
