<?php
require_once __DIR__ . '/config/auth.php';
requireAuth();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    redirect('/index.php');
}

$stmt = $pdo->prepare("SELECT * FROM books WHERE id = ? LIMIT 1");
$stmt->execute([$id]);
$book = $stmt->fetch();

if (!$book) {
    setFlash('warning', 'Data buku tidak ditemukan.');
    redirect('/index.php');
}

$errors = [];
$form = $book;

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

        $form = compact('kode_buku', 'judul', 'penulis', 'kategori', 'tahun_terbit', 'penerbit');

        if ($kode_buku === '') $errors[] = 'Kode buku wajib diisi.';
        if ($judul === '') $errors[] = 'Judul buku wajib diisi.';
        if ($penulis === '') $errors[] = 'Nama penulis wajib diisi.';
        if ($kategori === '') $errors[] = 'Kategori wajib diisi.';
        if ($tahun_terbit < 1901 || $tahun_terbit > (int)date('Y') + 1) {
            $errors[] = 'Tahun terbit harus valid (1901 - ' . ((int)date('Y') + 1) . ').';
        }
        if ($penerbit === '') $errors[] = 'Penerbit wajib diisi.';

        if (empty($errors)) {
            $cek = $pdo->prepare("SELECT id FROM books WHERE kode_buku = ? AND id != ? LIMIT 1");
            $cek->execute([$kode_buku, $id]);
            if ($cek->fetch()) {
                $errors[] = "Kode buku '{$kode_buku}' sudah dipakai oleh buku lain.";
            } else {
                $upd = $pdo->prepare("UPDATE books SET kode_buku=?, judul=?, penulis=?, kategori=?, tahun_terbit=?, penerbit=? WHERE id=?");
                $upd->execute([$kode_buku, $judul, $penulis, $kategori, $tahun_terbit, $penerbit, $id]);

                setFlash('success', "Data buku '{$judul}' berhasil diperbarui.");
                redirect('/index.php');
            }
        }
    }
}

$pageTitle = 'Edit Data Buku';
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
                    <h4 class="fw-bold mb-1">Edit Data Buku</h4>
                    <p class="text-muted small mb-4">Perbarui detail buku <strong><?= e($book['kode_buku']) ?></strong>.</p>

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
                                <input type="text" name="kode_buku" class="form-control" value="<?= e($form['kode_buku']) ?>" required>
                            </div>
                            <div class="col-md-8">
                                <label class="form-label small fw-semibold">Judul Buku <span class="text-danger">*</span></label>
                                <input type="text" name="judul" class="form-control" value="<?= e($form['judul']) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Penulis <span class="text-danger">*</span></label>
                                <input type="text" name="penulis" class="form-control" value="<?= e($form['penulis']) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Kategori <span class="text-danger">*</span></label>
                                <input type="text" name="kategori" class="form-control" value="<?= e($form['kategori']) ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Tahun Terbit <span class="text-danger">*</span></label>
                                <input type="number" name="tahun_terbit" min="1901" max="<?= date('Y') + 1 ?>" class="form-control" value="<?= e($form['tahun_terbit']) ?>" required>
                            </div>
                            <div class="col-md-8">
                                <label class="form-label small fw-semibold">Penerbit <span class="text-danger">*</span></label>
                                <input type="text" name="penerbit" class="form-control" value="<?= e($form['penerbit']) ?>" required>
                            </div>
                        </div>

                        <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                            <a href="<?= BASE_URL ?>/index.php" class="btn btn-light border">Batal</a>
                            <button type="submit" class="btn btn-primary px-4">
                                <i class="bi bi-check2-circle me-1"></i>Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
