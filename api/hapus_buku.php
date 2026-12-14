<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/auth.php';

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Sesi berakhir. Silakan login kembali.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Metode tidak valid.']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

if (!verifyCsrfToken($input['csrf_token'] ?? '')) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Token keamanan tidak valid.']);
    exit;
}

$id = filter_var($input['id'] ?? null, FILTER_VALIDATE_INT);
if (!$id) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'ID buku tidak valid.']);
    exit;
}

$stmt = $pdo->prepare("SELECT judul, sampul FROM books WHERE id = ? LIMIT 1");
$stmt->execute([$id]);
$book = $stmt->fetch();

if (!$book) {
    http_response_code(404);
    echo json_encode(['status' => 'error', 'message' => 'Data buku tidak ditemukan.']);
    exit;
}

$del = $pdo->prepare("DELETE FROM books WHERE id = ?");
$del->execute([$id]);

$uploadDir = __DIR__ . '/../uploads/covers/';
$dummyCovers = ['bk001.jpg','bk002.jpg','bk003.jpg','bk004.jpg','bk005.jpg','bk006.jpg','bk007.jpg','bk008.jpg','bk009.jpg','bk010.jpg','bk011.jpg','bk012.jpg'];
if ($book['sampul'] && !in_array($book['sampul'], $dummyCovers, true) && file_exists($uploadDir . $book['sampul'])) {
    @unlink($uploadDir . $book['sampul']);
}

echo json_encode(['status' => 'success', 'message' => "Buku '{$book['judul']}' berhasil dihapus."]);
