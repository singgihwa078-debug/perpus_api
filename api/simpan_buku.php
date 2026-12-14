<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/auth.php';

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Sesi login berakhir. Silakan masuk kembali.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Metode tidak diizinkan.']);
    exit;
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Token keamanan (CSRF) tidak valid.']);
    exit;
}

$id           = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$kode_buku    = strtoupper(trim($_POST['kode_buku'] ?? ''));
$judul        = trim($_POST['judul'] ?? '');
$penulis      = trim($_POST['penulis'] ?? '');
$kategori     = trim($_POST['kategori'] ?? '');
$tahun_terbit = (int)($_POST['tahun_terbit'] ?? 0);
$penerbit     = trim($_POST['penerbit'] ?? '');

$errors = [];
if ($kode_buku === '' || !preg_match('/^[A-Z0-9\-]{2,25}$/', $kode_buku)) {
    $errors['kode_buku'] = 'Kode buku wajib diisi (huruf kapital, angka, tanda hubung, 2-25 karakter).';
}
if (mb_strlen($judul) < 2) {
    $errors['judul'] = 'Judul buku wajib diisi minimal 2 karakter.';
}
if (mb_strlen($penulis) < 2) {
    $errors['penulis'] = 'Nama penulis wajib diisi minimal 2 karakter.';
}
if ($kategori === '') {
    $errors['kategori'] = 'Kategori buku wajib diisi.';
}
$maxYear = (int)date('Y') + 1;
if ($tahun_terbit < 1901 || $tahun_terbit > $maxYear) {
    $errors['tahun_terbit'] = "Tahun terbit harus antara 1901 hingga {$maxYear}.";
}
if ($penerbit === '') {
    $errors['penerbit'] = 'Nama penerbit wajib diisi.';
}

// Validasi Upload Foto Sampul (opsional saat edit, opsional/direkomendasikan saat tambah)
$uploadDir = __DIR__ . '/../uploads/covers/';
$newCoverName = null;
$dummyCovers = ['bk001.jpg','bk002.jpg','bk003.jpg','bk004.jpg','bk005.jpg','bk006.jpg','bk007.jpg','bk008.jpg','bk009.jpg','bk010.jpg','bk011.jpg','bk012.jpg'];

if (isset($_FILES['sampul']) && $_FILES['sampul']['error'] !== UPLOAD_ERR_NO_FILE) {
    if ($_FILES['sampul']['error'] !== UPLOAD_ERR_OK) {
        $errors['sampul'] = 'Terjadi kesalahan saat mengunggah foto sampul.';
    } elseif ($_FILES['sampul']['size'] > 2 * 1024 * 1024) {
        $errors['sampul'] = 'Ukuran foto sampul maksimal 2MB.';
    } else {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($_FILES['sampul']['tmp_name']);
        $allowedMimes = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        if (!isset($allowedMimes[$mime])) {
            $errors['sampul'] = 'Format gambar harus JPG, PNG, atau WEBP.';
        } else {
            $newCoverName = 'cover_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $allowedMimes[$mime];
            if (!move_uploaded_file($_FILES['sampul']['tmp_name'], $uploadDir . $newCoverName)) {
                $errors['sampul'] = 'Gagal menyimpan file gambar ke server.';
            }
        }
    }
}

if (!empty($errors)) {
    if ($newCoverName && file_exists($uploadDir . $newCoverName)) {
        @unlink($uploadDir . $newCoverName);
    }
    http_response_code(422);
    echo json_encode(['status' => 'error', 'message' => 'Validasi input gagal. Periksa kembali formulir Anda.', 'errors' => $errors]);
    exit;
}

try {
    if ($id) {
        // Mode Update
        $stmtCheck = $pdo->prepare("SELECT id FROM books WHERE kode_buku = ? AND id != ? LIMIT 1");
        $stmtCheck->execute([$kode_buku, $id]);
        if ($stmtCheck->fetch()) {
            if ($newCoverName && file_exists($uploadDir . $newCoverName)) @unlink($uploadDir . $newCoverName);
            http_response_code(422);
            echo json_encode(['status' => 'error', 'message' => 'Kode buku sudah digunakan oleh buku lain.', 'errors' => ['kode_buku' => 'Kode buku sudah terdaftar.']]);
            exit;
        }

        $stmtOld = $pdo->prepare("SELECT sampul FROM books WHERE id = ? LIMIT 1");
        $stmtOld->execute([$id]);
        $oldBook = $stmtOld->fetch();
        if (!$oldBook) {
            if ($newCoverName && file_exists($uploadDir . $newCoverName)) @unlink($uploadDir . $newCoverName);
            http_response_code(404);
            echo json_encode(['status' => 'error', 'message' => 'Data buku tidak ditemukan.']);
            exit;
        }

        $finalCover = $newCoverName ?? $oldBook['sampul'];
        $upd = $pdo->prepare("UPDATE books SET kode_buku=?, judul=?, penulis=?, kategori=?, tahun_terbit=?, penerbit=?, sampul=? WHERE id=?");
        $upd->execute([$kode_buku, $judul, $penulis, $kategori, $tahun_terbit, $penerbit, $finalCover, $id]);

        if ($newCoverName && $oldBook['sampul'] && !in_array($oldBook['sampul'], $dummyCovers, true) && file_exists($uploadDir . $oldBook['sampul'])) {
            @unlink($uploadDir . $oldBook['sampul']);
        }

        echo json_encode(['status' => 'success', 'message' => "Data buku '{$judul}' berhasil diperbarui."]);
    } else {
        // Mode Insert
        $stmtCheck = $pdo->prepare("SELECT id FROM books WHERE kode_buku = ? LIMIT 1");
        $stmtCheck->execute([$kode_buku]);
        if ($stmtCheck->fetch()) {
            if ($newCoverName && file_exists($uploadDir . $newCoverName)) @unlink($uploadDir . $newCoverName);
            http_response_code(422);
            echo json_encode(['status' => 'error', 'message' => 'Kode buku sudah terdaftar.', 'errors' => ['kode_buku' => 'Kode buku sudah digunakan.']]);
            exit;
        }

        $ins = $pdo->prepare("INSERT INTO books (kode_buku, judul, penulis, kategori, tahun_terbit, penerbit, sampul) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $ins->execute([$kode_buku, $judul, $penulis, $kategori, $tahun_terbit, $penerbit, $newCoverName]);

        echo json_encode(['status' => 'success', 'message' => "Buku baru '{$judul}' berhasil ditambahkan."]);
    }
} catch (PDOException $e) {
    if ($newCoverName && file_exists($uploadDir . $newCoverName)) @unlink($uploadDir . $newCoverName);
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Kesalahan database: ' . $e->getMessage()]);
}
