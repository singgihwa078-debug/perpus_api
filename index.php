<?php
require_once __DIR__ . '/config/auth.php';
requireAuth();

$stats = $pdo->query("SELECT 
    COUNT(*) AS total_buku,
    COUNT(DISTINCT kategori) AS total_kategori,
    COUNT(DISTINCT penulis) AS total_penulis,
    COALESCE(MAX(tahun_terbit), '-') AS tahun_terbaru
    FROM books")->fetch();

$kategoriList = $pdo->query("SELECT DISTINCT kategori FROM books ORDER BY kategori ASC")->fetchAll(PDO::FETCH_COLUMN);

$pageTitle = 'Dashboard Manajemen Buku';
require_once __DIR__ . '/includes/header.php';
?>
<div class="app-wrapper">
    <?php require_once __DIR__ . '/includes/sidebar.php'; ?>

    <div class="app-main">
        <!-- Topbar Ringkas (Hanya tombol sidebar mobile, judul halaman, & toggle Dark Mode) -->
        <header class="topbar-header d-flex align-items-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3">
                <button type="button" class="btn btn-outline-secondary btn-sm d-lg-none" id="btnOpenSidebar">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <div>
                    <h5 class="fw-bold mb-0">Dashboard Manajemen Perpustakaan</h5>
                    <small class="text-muted d-none sm-inline">Kelola koleksi buku, analisis grafik, dan laporan digital</small>
                </div>
            </div>

            <div class="d-flex align-items-center gap-2">
                <span id="apiStatusBadge" class="badge bg-secondary-subtle text-secondary border d-none d-md-inline-flex align-items-center">
                    JSON API Ready
                </span>
                <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" id="btnToggleDarkMode" title="Ubah Tema Terang / Gelap">
                    <i class="bi bi-moon-stars-fill me-1" id="darkModeIcon"></i>
                    <span id="darkModeLabel">Dark Mode</span>
                </button>
                <button type="button" class="btn btn-primary btn-sm px-3" id="btnOpenTambahModal">
                    <i class="bi bi-plus-lg me-1"></i>Tambah Buku
                </button>
            </div>
        </header>

        <main class="p-3 p-md-4">
            <!-- Section 1: 4 Kartu Statistik -->
            <section id="sectionStatistik" class="mb-4">
                <div class="row g-3">
                    <div class="col-sm-6 col-xl-3">
                        <div class="stat-card p-4 d-flex align-items-center justify-content-between">
                            <div>
                                <div class="text-muted small fw-semibold mb-1">Total Buku</div>
                                <div class="fs-2 fw-bold" id="statTotalBuku"><?= (int)$stats['total_buku'] ?></div>
                            </div>
                            <div class="stat-icon bg-primary-subtle text-primary">
                                <i class="bi bi-book-fill"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6 col-xl-3">
                        <div class="stat-card p-4 d-flex align-items-center justify-content-between">
                            <div>
                                <div class="text-muted small fw-semibold mb-1">Jumlah Kategori</div>
                                <div class="fs-2 fw-bold" id="statTotalKategori"><?= (int)$stats['total_kategori'] ?></div>
                            </div>
                            <div class="stat-icon bg-success-subtle text-success">
                                <i class="bi bi-grid-fill"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6 col-xl-3">
                        <div class="stat-card p-4 d-flex align-items-center justify-content-between">
                            <div>
                                <div class="text-muted small fw-semibold mb-1">Jumlah Penulis</div>
                                <div class="fs-2 fw-bold" id="statTotalPenulis"><?= (int)$stats['total_penulis'] ?></div>
                            </div>
                            <div class="stat-icon bg-warning-subtle text-warning">
                                <i class="bi bi-pen-fill"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6 col-xl-3">
                        <div class="stat-card p-4 d-flex align-items-center justify-content-between">
                            <div>
                                <div class="text-muted small fw-semibold mb-1">Tahun Terbit Terbaru</div>
                                <div class="fs-2 fw-bold" id="statTahunTerbaru"><?= e($stats['tahun_terbaru']) ?></div>
                            </div>
                            <div class="stat-icon bg-info-subtle text-info">
                                <i class="bi bi-calendar2-check-fill"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Section 2: Statistik Berbentuk Grafik -->
            <section class="mb-4">
                <div class="row g-3">
                    <div class="col-lg-7">
                        <div class="panel-card p-4 h-100">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h6 class="fw-bold mb-0"><i class="bi bi-bar-chart-fill text-primary me-2"></i>Distribusi Buku per Kategori</h6>
                                <span class="badge bg-primary-subtle text-primary">Bar Chart</span>
                            </div>
                            <div style="height: 240px;">
                                <canvas id="chartKategoriCanvas"></canvas>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-5">
                        <div class="panel-card p-4 h-100">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h6 class="fw-bold mb-0"><i class="bi bi-graph-up-arrow text-success me-2"></i>Tren Tahun Terbit Koleksi</h6>
                                <span class="badge bg-success-subtle text-success">Line Chart</span>
                            </div>
                            <div style="height: 240px;">
                                <canvas id="chartTahunCanvas"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Section 3: Tabel Koleksi Buku (Fetch API + Search + Filter + Sorting Tahun + Pagination + Export Hasil Pencarian) -->
            <section id="sectionKoleksi">
                <div class="panel-card p-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div>
                            <h5 class="fw-bold mb-0">Data Koleksi Buku</h5>
                            <small class="text-muted">Menampilkan data secara dinamis dari <code>data_json.php</code> via Fetch API</small>
                        </div>

                        <!-- Tombol Cetak Kategori & Export Hasil Pencarian -->
                        <div class="d-flex flex-wrap gap-2">
                            <button type="button" class="btn btn-outline-primary btn-sm" id="btnOpenCetakKategoriModal">
                                <i class="bi bi-printer me-1"></i>Cetak per Kategori
                            </button>
                            <button type="button" class="btn btn-success btn-sm" id="btnExportFilteredExcel">
                                <i class="bi bi-file-earmark-excel me-1"></i>Export Excel (Hasil Filter)
                            </button>
                            <button type="button" class="btn btn-danger btn-sm" id="btnExportFilteredPdf">
                                <i class="bi bi-file-earmark-pdf me-1"></i>Export PDF (Hasil Filter)
                            </button>
                        </div>
                    </div>

                    <!-- Toolbar Pencarian, Filter Kategori, Sorting Tahun, & Limit Pagination -->
                    <div class="row g-2 mb-3">
                        <div class="col-md-4">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text"><i class="bi bi-search"></i></span>
                                <input type="text" id="searchInput" class="form-control" placeholder="Cari kode, judul, penulis, penerbit...">
                            </div>
                        </div>
                        <div class="col-sm-6 col-md-3">
                            <select id="filterKategori" class="form-select form-select-sm">
                                <option value="">Semua Kategori</option>
                                <?php foreach ($kategoriList as $kat): ?>
                                    <option value="<?= e($kat) ?>"><?= e($kat) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-sm-6 col-md-3">
                            <select id="sortBy" class="form-select form-select-sm">
                                <option value="terbaru_input">Urutkan: Input Terbaru</option>
                                <option value="tahun_desc">Tahun Terbit: Terbaru ke Terlama</option>
                                <option value="tahun_asc">Tahun Terbit: Terlama ke Terbaru</option>
                                <option value="judul_asc">Judul Buku: A - Z</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select id="perPageSelect" class="form-select form-select-sm">
                                <option value="5">5 / halaman</option>
                                <option value="6" selected>6 / halaman</option>
                                <option value="10">10 / halaman</option>
                                <option value="20">20 / halaman</option>
                            </select>
                        </div>
                    </div>

                    <!-- Tabel Data -->
                    <div class="table-responsive">
                        <table class="table table-hover table-custom align-middle mb-3">
                            <thead>
                                <tr>
                                    <th style="width:45px;">No</th>
                                    <th style="width:65px;">Sampul</th>
                                    <th>Kode Buku</th>
                                    <th>Judul Buku</th>
                                    <th>Penulis</th>
                                    <th>Kategori</th>
                                    <th class="text-center">Tahun</th>
                                    <th>Penerbit</th>
                                    <th class="text-end" style="width:140px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="booksTableBody">
                                <tr>
                                    <td colspan="9" class="text-center py-5 text-muted">
                                        <div class="spinner-border spinner-border-sm text-primary me-2"></div>
                                        Memuat data buku dari API...
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Footer Tabel: Info Jumlah Data & Kontrol Pagination -->
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-2 border-top">
                        <div class="small text-muted" id="paginationInfo">Memuat informasi halaman...</div>
                        <nav aria-label="Navigasi halaman buku">
                            <ul class="pagination pagination-sm mb-0" id="paginationControls"></ul>
                        </nav>
                    </div>
                </div>
            </section>
        </main>

<!-- Modal Form Tambah / Edit Buku dengan Validasi Input & Preview Sampul -->
<div class="modal fade" id="modalFormBuku" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="modalFormTitle">Tambah Data Buku Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="formBuku" enctype="multipart/form-data" novalidate>
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?= e(generateCsrfToken()) ?>">
                    <input type="hidden" name="id" id="bookId" value="">

                    <div class="row g-3">
                        <div class="col-md-8">
                            <div class="row g-3">
                                <div class="col-sm-5">
                                    <label class="form-label small fw-semibold">Kode Buku <span class="text-danger">*</span></label>
                                    <input type="text" name="kode_buku" id="kodeBuku" class="form-control text-uppercase" placeholder="BK-013" required>
                                    <div class="invalid-feedback" id="err_kode_buku">Kode buku wajib diisi (contoh: BK-013).</div>
                                </div>
                                <div class="col-sm-7">
                                    <label class="form-label small fw-semibold">Tahun Terbit <span class="text-danger">*</span></label>
                                    <input type="number" name="tahun_terbit" id="tahunTerbit" class="form-control" min="1901" max="<?= date('Y') + 1 ?>" value="<?= date('Y') ?>" required>
                                    <div class="invalid-feedback" id="err_tahun_terbit">Masukkan tahun terbit valid (1901 - <?= date('Y') + 1 ?>).</div>
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-semibold">Judul Buku <span class="text-danger">*</span></label>
                                    <input type="text" name="judul" id="judulBuku" class="form-control" placeholder="Masukkan judul lengkap buku" required>
                                    <div class="invalid-feedback" id="err_judul">Judul buku minimal 2 karakter.</div>
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label small fw-semibold">Penulis <span class="text-danger">*</span></label>
                                    <input type="text" name="penulis" id="penulisBuku" class="form-control" placeholder="Nama pengarang" required>
                                    <div class="invalid-feedback" id="err_penulis">Nama penulis wajib diisi.</div>
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label small fw-semibold">Kategori <span class="text-danger">*</span></label>
                                    <input type="text" name="kategori" id="kategoriBuku" list="datalistKategori" class="form-control" placeholder="Pilih / ketik kategori" required>
                                    <datalist id="datalistKategori">
                                        <?php foreach ($kategoriList as $kat): ?>
                                            <option value="<?= e($kat) ?>">
                                        <?php endforeach; ?>
                                    </datalist>
                                    <div class="invalid-feedback" id="err_kategori">Kategori buku wajib diisi.</div>
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-semibold">Penerbit <span class="text-danger">*</span></label>
                                    <input type="text" name="penerbit" id="penerbitBuku" class="form-control" placeholder="Nama penerbit" required>
                                    <div class="invalid-feedback" id="err_penerbit">Penerbit wajib diisi.</div>
                                </div>
                            </div>
                        </div>

                        <!-- Kolom Upload & Preview Foto Sampul -->
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Foto Sampul Buku</label>
                            <div class="d-flex flex-column align-items-center p-3 border rounded-3">
                                <div class="cover-preview-box mb-3" id="coverPreviewBox">
                                    <div class="text-center text-muted small p-2" id="coverPlaceholder">
                                        <i class="bi bi-image fs-2 d-block mb-1"></i>
                                        Belum ada sampul
                                    </div>
                                    <img src="" alt="Preview Sampul" id="coverPreviewImg" class="d-none">
                                </div>
                                <input type="file" name="sampul" id="sampulInput" class="form-control form-control-sm" accept="image/jpeg,image/png,image/webp">
                                <div class="invalid-feedback" id="err_sampul">Format JPG/PNG/WEBP maksimal 2MB.</div>
                                <small class="text-muted text-center mt-2" style="font-size:0.72rem;">JPG, PNG, WEBP • Maks. 2MB</small>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary px-4" id="btnSimpanBuku">
                        <i class="bi bi-save me-1"></i>Simpan Data Buku
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Cetak Laporan Berdasarkan Kategori -->
<div class="modal fade" id="modalCetakKategori" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="bi bi-printer-fill text-primary me-2"></i>Cetak Laporan Berdasarkan Kategori</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="text-muted small">Pilih kategori koleksi buku yang ingin dicetak atau diunduh sebagai laporan PDF.</p>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Pilih Kategori Buku</label>
                    <select id="selectCetakKategori" class="form-select">
                        <option value="">-- Semua Kategori --</option>
                        <?php foreach ($kategoriList as $kat): ?>
                            <option value="<?= e($kat) ?>"><?= e($kat) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Tutup</button>
                <button type="button" class="btn btn-outline-danger" id="btnDownloadPdfKategori">
                    <i class="bi bi-download me-1"></i>Unduh PDF
                </button>
                <button type="button" class="btn btn-primary" id="btnPrintPdfKategori">
                    <i class="bi bi-printer me-1"></i>Buka &amp; Cetak Laporan
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Preview Sampul Besar -->
<div class="modal fade" id="modalPreviewCover" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-sm modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h6 class="modal-title fw-bold text-truncate" id="previewCoverTitle">Sampul Buku</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center p-3">
                <img src="" id="previewCoverFullImg" class="img-fluid rounded shadow-sm" alt="Sampul">
            </div>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
