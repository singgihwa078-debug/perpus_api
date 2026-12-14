<?php
require_once __DIR__ . '/config/auth.php';
requireAuth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/index.php');
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
    setFlash('danger', 'Token keamanan tidak valid.');
    redirect('/index.php');
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    setFlash('danger', 'ID buku tidak valid.');
    redirect('/index.php');
}

$stmt = $pdo->prepare("SELECT judul, kode_buku FROM books WHERE id = ? LIMIT 1");
$stmt->execute([$id]);
$book = $stmt->fetch();

if ($book) {
    $del = $pdo->prepare("DELETE FROM books WHERE id = ?");
    $del->execute([$id]);
    setFlash('success', "Buku '{$book['judul']}' ({$book['kode_buku']}) berhasil dihapus.");
} else {
    setFlash('warning', 'Data buku tidak ditemukan.');
}

redirect('/index.php');
