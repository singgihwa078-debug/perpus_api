<div class="sidebar-backdrop" id="sidebarBackdrop"></div>

<aside class="app-sidebar" id="appSidebar">
    <div class="sidebar-brand d-flex align-items-center justify-content-between">
        <a href="<?= BASE_URL ?>/index.php" class="d-flex align-items-center gap-2 text-decoration-none text-white">
            <span class="bg-primary text-white rounded-3 d-inline-flex align-items-center justify-content-center shadow-sm" style="width:38px;height:38px;">
                <i class="bi bi-book-half fs-5"></i>
            </span>
            <div>
                <div class="fw-bold lh-1" style="font-size:1.05rem;">PERPUS<span class="text-info">API</span></div>
                <small class="text-white-50" style="font-size:0.7rem;">Library Management</small>
            </div>
        </a>
        <button type="button" class="btn btn-sm text-white-50 d-lg-none" id="btnCloseSidebar">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>

    <div class="sidebar-nav">
        <div class="sidebar-label">Menu Utama</div>
        <a href="#sectionStatistik" class="sidebar-link active">
            <i class="bi bi-grid-1x2-fill"></i>
            <span>Dashboard &amp; Grafik</span>
        </a>
        <a href="#sectionKoleksi" class="sidebar-link">
            <i class="bi bi-journal-bookmark-fill"></i>
            <span>Data Koleksi Buku</span>
        </a>
        <a href="javascript:void(0)" class="sidebar-link" id="sidebarBtnTambahBuku">
            <i class="bi bi-plus-circle-fill"></i>
            <span>Tambah Buku Baru</span>
        </a>

        <div class="sidebar-label mt-2">Laporan &amp; Ekspor</div>
        <a href="javascript:void(0)" class="sidebar-link" id="sidebarBtnCetakKategori">
            <i class="bi bi-printer-fill"></i>
            <span>Cetak per Kategori</span>
        </a>
        <a href="javascript:void(0)" class="sidebar-link" id="sidebarBtnExportExcel">
            <i class="bi bi-file-earmark-excel-fill text-success"></i>
            <span>Export Excel (.xlsx)</span>
        </a>
        <a href="javascript:void(0)" class="sidebar-link" id="sidebarBtnExportPdf">
            <i class="bi bi-file-earmark-pdf-fill text-danger"></i>
            <span>Export PDF</span>
        </a>

        <div class="sidebar-label mt-2">Developer API</div>
        <a href="<?= BASE_URL ?>/data_json.php" target="_blank" class="sidebar-link">
            <i class="bi bi-filetype-json text-info"></i>
            <span>Endpoint JSON API</span>
        </a>
    </div>

    <div class="sidebar-footer">
        <div class="d-flex align-items-center gap-2 mb-3">
            <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center fw-bold" style="width:36px;height:36px;flex-shrink:0;">
                <?= strtoupper(substr($_SESSION['admin_username'] ?? 'A', 0, 1)) ?>
            </div>
            <div class="min-w-0">
                <div class="text-white small fw-semibold text-truncate"><?= e($_SESSION['admin_nama'] ?? 'Administrator') ?></div>
                <div class="text-white-50" style="font-size:0.72rem;">@<?= e($_SESSION['admin_username'] ?? 'admin') ?></div>
            </div>
        </div>
        <a href="<?= BASE_URL ?>/logout.php" id="btnLogout" class="btn btn-outline-danger btn-sm w-100">
            <i class="bi bi-box-arrow-right me-1"></i>Keluar Sistem
        </a>
    </div>
</aside>
