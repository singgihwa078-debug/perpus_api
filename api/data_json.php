<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache, must-revalidate');

require_once __DIR__ . '/../config/auth.php';

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized'], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $search   = trim($_GET['q'] ?? '');
    $kategori = trim($_GET['kategori'] ?? '');
    $sort     = $_GET['sort'] ?? 'terbaru_input';
    $page     = max(1, (int)($_GET['page'] ?? 1));
    $limit    = max(1, min(50, (int)($_GET['limit'] ?? 6)));

    $whereSql = " WHERE 1=1";
    $params = [];

    if ($search !== '') {
        $whereSql .= " AND (kode_buku LIKE ? OR judul LIKE ? OR penulis LIKE ? OR penerbit LIKE ?)";
        $like = '%' . $search . '%';
        array_push($params, $like, $like, $like, $like);
    }

    if ($kategori !== '') {
        $whereSql .= " AND kategori = ?";
        $params[] = $kategori;
    }

    // Hitung total data sesuai filter untuk Pagination
    $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM books" . $whereSql);
    $stmtCount->execute($params);
    $totalFiltered = (int)$stmtCount->fetchColumn();
    $totalPages = max(1, (int)ceil($totalFiltered / $limit));
    if ($page > $totalPages) {
        $page = $totalPages;
    }
    $offset = ($page - 1) * $limit;

    // Sorting berdasarkan tahun terbit atau default
    $orderSql = match ($sort) {
        'tahun_desc' => " ORDER BY tahun_terbit DESC, id DESC",
        'tahun_asc'  => " ORDER BY tahun_terbit ASC, id ASC",
        'judul_asc'  => " ORDER BY judul ASC",
        default      => " ORDER BY id DESC",
    };

    $dataSql = "SELECT id, kode_buku, judul, penulis, kategori, tahun_terbit, penerbit, sampul, created_at 
                FROM books" . $whereSql . $orderSql . " LIMIT {$limit} OFFSET {$offset}";
    $stmtData = $pdo->prepare($dataSql);
    $stmtData->execute($params);
    $books = $stmtData->fetchAll();

    // Statistik keseluruhan & agregasi grafik per kategori + per tahun
    $stats = $pdo->query("SELECT 
        COUNT(*) AS total_buku,
        COUNT(DISTINCT kategori) AS total_kategori,
        COUNT(DISTINCT penulis) AS total_penulis,
        COALESCE(MAX(tahun_terbit), '-') AS tahun_terbaru
        FROM books")->fetch();

    $chartKategori = $pdo->query("SELECT kategori, COUNT(*) AS jumlah FROM books GROUP BY kategori ORDER BY jumlah DESC")->fetchAll();
    $chartTahun    = $pdo->query("SELECT tahun_terbit, COUNT(*) AS jumlah FROM books GROUP BY tahun_terbit ORDER BY tahun_terbit ASC")->fetchAll();
    $kategoriList  = $pdo->query("SELECT DISTINCT kategori FROM books ORDER BY kategori ASC")->fetchAll(PDO::FETCH_COLUMN);

    echo json_encode([
        'status' => 'success',
        'pagination' => [
            'current_page'   => $page,
            'per_page'       => $limit,
            'total_records'  => $totalFiltered,
            'total_pages'    => $totalPages
        ],
        'statistics'     => $stats,
        'chart_kategori' => $chartKategori,
        'chart_tahun'    => $chartTahun,
        'kategori_list'  => $kategoriList,
        'data'           => $books
    ], JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
