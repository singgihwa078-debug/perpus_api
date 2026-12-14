<?php
require_once __DIR__ . '/config/auth.php';
requireAuth();

$errors = [];
$old = [
    'kode_buku'    => '',
    'judul'        => '',
    'penulis'      => '',
    'kategori'     => '',
    'tahun_terbit' => date('Y'),
    'penerbit'     => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Token keamanan tidak valid.';
    } else {
        $kode_buku    = strtoupper(trim($_POST['kode_buku'] ?? ''));
        $judul        = trim($_POST['judul'] ?? '');
        $penulis      = trim($_POST['penulis'] ?? '');
        $kategori     = trim($_POST['kategori'] ?? '');
        $tahun_terbit = (int)($_POST['tahun_terbit'] ?? 0);
        $penerbit     = trim($_POST['penerbit'] ?? '');

        $old = compact('kode_buku', 'judul', 'penulis', 'kategori', 'tahun_terbit', 'penerbit');

        if ($kode_buku === '') $errors[] = 'Kode buku wajib diisi.';
        if ($judul === '') $errors[] = 'Judul buku wajib diisi.';
        if ($penulis === '') $errors[] = 'Nama penulis wajib diisi.';
        if ($kategori === '') $errors[] = 'Kategori wajib diisi.';
        if ($tahun_terbit < 1901 || $tahun_terbit > (int)date('Y') + 1) {
            $errors[] = 'Tahun terbit harus valid (1901 - ' . ((int)date('Y') + 1) . ').';
        }
        if ($penerbit === '') $errors[] = 'Penerbit wajib diisi.';

        if (empty($errors)) {
            $cek = $pdo->prepare("SELECT id FROM books WHERE kode_buku = ? LIMIT 1");
            $cek->execute([$kode_buku]);
            if ($cek->fetch()) {
                $errors[] = "Kode buku '{$kode_buku}' sudah terdaftar. Gunakan kode lain.";
            } else {
                $stmt = $pdo->prepare("INSERT INTO books (kode_buku, judul, penulis, kategori, tahun_terbit, penerbit) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$kode_buku, $judul, $penulis, $kategori, $tahun_terbit, $penerbit]);

                setFlash('success', "Buku '{$judul}' ({$kode_buku}) berhasil ditambahkan.");
                redirect('/index.php');
            }
        }
    }
}

$pageTitle = 'Tambah Data Buku';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>
<main class="py-4">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-7">
                <a href="<?= BASE_URL ?>/index.php" class="btn btn-outline-secondary btn-sm mb-3">
                    <i class="bi bi-arrow-left me-1"></i>Kembali ke Dashboard
                </a>

                <div class="panel-card p-4 p-md-5">
                    <h4 class="fw-bold mb-1">Tambah Data Buku Baru</h4>
                    <p class="text-muted small mb-4">Lengkapi informasi bibliografi buku di bawah ini.</p>

                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger small">
                            <ul class="mb-0 ps-3">
                                <?php foreach ($errors as $err): ?>
                                    <li><?= e($err) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="">
                        <input type="hidden" name="csrf_token" value="<?= e(generateCsrfToken()) ?>">

                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Kode Buku <span class="text-danger">*</span></label>
                                <input type="text" name="kode_buku" class="form-control" placeholder="Contoh: BK-013" value="<?= e($old['kode_buku']) ?>" required>
                            </div>
                            <div class="col-md-8">
                                <label class="form-label small fw-semibold">Judul Buku <span class="text-danger">*</span></label>
                                <input type="text" name="judul" class="form-control" placeholder="Masukkan judul lengkap buku" value="<?= e($old['judul']) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Penulis <span class="text-danger">*</span></label>
                                <input type="text" name="penulis" class="form-control" placeholder="Nama pengarang" value="<?= e($old['penulis']) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Kategori <span class="text-danger">*</span></label>
                                <input type="text" name="kategori" list="listKategori" class="form-control" placeholder="Pilih atau ketik kategori" value="<?= e($old['kategori']) ?>" required>
                                <datalist id="listKategori">
                                    <option value="Teknologi Informasi">
                                    <option value="Ilmu Komputer">
                                    <option value="Rekayasa Perangkat Lunak">
                                    <option value="Sastra & Fiksi">
                                    <option value="Sastra Klasik">
                                    <option value="Pengembangan Diri">
                                    <option value="Sejarah & Budaya">
                                </datalist>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Tahun Terbit <span class="text-danger">*</span></label>
                                <input type="number" name="tahun_terbit" min="1901" max="<?= date('Y') + 1 ?>" class="form-control" value="<?= e($old['tahun_terbit']) ?>" required>
                            </div>
                            <div class="col-md-8">
                                <label class="form-label small fw-semibold">Penerbit <span class="text-danger">*</span></label>
                                <input type="text" name="penerbit" class="form-control" placeholder="Nama penerbit" value="<?= e($old['penerbit']) ?>" required>
                            </div>
                        </div>

                        <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                            <a href="<?= BASE_URL ?>/index.php" class="btn btn-light border">Batal</a>
                            <button type="submit" class="btn btn-primary px-4">
                                <i class="bi bi-save me-1"></i>Simpan Buku
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
