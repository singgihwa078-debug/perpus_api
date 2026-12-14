<?php
require_once __DIR__ . '/../config/auth.php';
$pageTitle = $pageTitle ?? 'Dashboard Perpustakaan';
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | PERPUS API</title>
    <script>
        (function() {
            const savedTheme = localStorage.getItem('perpus_theme') || 'light';
            document.documentElement.setAttribute('data-bs-theme', savedTheme);
        })();
        window.BASE_URL = "<?= BASE_URL ?>";
        window.CSRF_TOKEN = "<?= e(generateCsrfToken()) ?>";
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>
