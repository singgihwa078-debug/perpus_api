<?php
require_once __DIR__ . '/../config/auth.php';
requireAuth();

$search   = trim($_GET['q'] ?? '');
$kategori = trim($_GET['kategori'] ?? '');
$sort     = $_GET['sort'] ?? 'terbaru_input';
$mode     = $_GET['mode'] ?? 'download'; // 'download' atau 'inline' (cetak langsung)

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

$orderSql = match ($sort) {
    'terbaru_input' => " ORDER BY id DESC",
    'tahun_desc'    => " ORDER BY tahun_terbit DESC, id DESC",
    'tahun_asc'     => " ORDER BY tahun_terbit ASC, id ASC",
    'judul_asc'     => " ORDER BY judul ASC",
    default         => " ORDER BY kode_buku ASC",
};

$stmt = $pdo->prepare("SELECT kode_buku, judul, penulis, kategori, tahun_terbit, penerbit FROM books" . $whereSql . $orderSql);
$stmt->execute($params);
$books = $stmt->fetchAll();

$filterInfo = [];
if ($kategori !== '') $filterInfo[] = "Kategori: {$kategori}";
if ($search !== '')   $filterInfo[] = "Pencarian: \"{$search}\"";
$subtitle = empty($filterInfo) ? "Semua Kategori & Koleksi" : implode(" | ", $filterInfo);

class SimpleNativePdf {
    private array $pages = [];
    private string $currentStream = '';
    private float $y = 545.0;
    private int $pageNo = 0;
    private string $subtitle;
    private int $totalRows;

    public function __construct(string $subtitle, int $totalRows = 0) {
        $this->subtitle = $subtitle;
        $this->totalRows = $totalRows;
        $this->addPage();
    }

    private function esc(string $text): string {
        $converted = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $text);
        if ($converted === false) {
            $converted = $text;
        }
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $converted);
    }

    private function fitText(string $text, int $maxChars): string {
        $text = trim(preg_replace('/\s+/', ' ', $text));
        if (mb_strlen($text, 'UTF-8') > $maxChars) {
            return mb_substr($text, 0, $maxChars - 3, 'UTF-8') . '...';
        }
        return $text;
    }

    public function addPage(): void {
        if ($this->pageNo > 0) {
            $this->pages[] = $this->currentStream;
        }
        $this->pageNo++;
        $this->currentStream = '';
        $this->y = 545.0;

        $this->drawRect(36, 512, 770, 52, [0.06, 0.09, 0.16], true);
        $this->drawText(48, 542, 'LAPORAN DATA KOLEKSI BUKU PERPUSTAKAAN', 14, true, [1, 1, 1]);
        $this->drawText(48, 524, $this->fitText($this->subtitle, 65) . ' | Dicetak: ' . date('d-m-Y H:i') . ' WIB | Total: ' . $this->totalRows . ' Buku | Hal. ' . $this->pageNo, 8.5, false, [0.8, 0.85, 0.95]);

        $this->y = 482.0;
        $this->drawRect(36, $this->y, 770, 22, [0.12, 0.23, 0.54], true);
        $this->drawText(42,  $this->y + 7, 'No', 9, true, [1, 1, 1]);
        $this->drawText(72,  $this->y + 7, 'Kode', 9, true, [1, 1, 1]);
        $this->drawText(135, $this->y + 7, 'Judul Buku', 9, true, [1, 1, 1]);
        $this->drawText(385, $this->y + 7, 'Penulis', 9, true, [1, 1, 1]);
        $this->drawText(525, $this->y + 7, 'Kategori', 9, true, [1, 1, 1]);
        $this->drawText(650, $this->y + 7, 'Tahun', 9, true, [1, 1, 1]);
        $this->drawText(692, $this->y + 7, 'Penerbit', 9, true, [1, 1, 1]);

        $this->y -= 20.0;
    }

    public function addRow(int $no, array $b): void {
        if ($this->y < 48.0) {
            $this->addPage();
        }
        if ($no > 0 && $no % 2 === 0) {
            $this->drawRect(36, $this->y, 770, 20, [0.96, 0.97, 0.99], true);
        }
        $this->drawRect(36, $this->y, 770, 20, [0.82, 0.85, 0.9], false);

        $noLabel = $no > 0 ? (string)$no : '-';
        $tahunLabel = !empty($b['tahun_terbit']) ? (string)$b['tahun_terbit'] : '-';

        $this->drawText(42,  $this->y + 6, $noLabel, 8.5, false, [0.1, 0.1, 0.1]);
        $this->drawText(72,  $this->y + 6, $this->fitText((string)$b['kode_buku'], 11), 8.5, true, [0.11, 0.3, 0.84]);
        $this->drawText(135, $this->y + 6, $this->fitText((string)$b['judul'], 46), 8.5, false, [0.05, 0.08, 0.15]);
        $this->drawText(385, $this->y + 6, $this->fitText((string)$b['penulis'], 24), 8.5, false, [0.15, 0.2, 0.28]);
        $this->drawText(525, $this->y + 6, $this->fitText((string)$b['kategori'], 22), 8.5, false, [0.15, 0.2, 0.28]);
        $this->drawText(652, $this->y + 6, $tahunLabel, 8.5, false, [0.15, 0.2, 0.28]);
        $this->drawText(692, $this->y + 6, $this->fitText((string)$b['penerbit'], 20), 8.5, false, [0.15, 0.2, 0.28]);

        $this->y -= 20.0;
    }

    private function drawText(float $x, float $y, string $text, float $size, bool $bold, array $rgb): void {
        $font = $bold ? '/F2' : '/F1';
        $this->currentStream .= sprintf(
            "BT %s %.1F Tf %.2F %.2F %.2F rg %.2F %.2F Td (%s) Tj ET\n",
            $font, $size, $rgb[0], $rgb[1], $rgb[2], $x, $y, $this->esc($text)
        );
    }

    private function drawRect(float $x, float $y, float $w, float $h, array $rgb, bool $fill): void {
        if ($fill) {
            $this->currentStream .= sprintf("%.2F %.2F %.2F rg %.2F %.2F %.2F %.2F re f\n", $rgb[0], $rgb[1], $rgb[2], $x, $y, $w, $h);
        } else {
            $this->currentStream .= sprintf("0.4 w %.2F %.2F %.2F RG %.2F %.2F %.2F %.2F re S\n", $rgb[0], $rgb[1], $rgb[2], $x, $y, $w, $h);
        }
    }

    public function output(): string {
        $pages = $this->pages;
        $pages[] = $this->currentStream;
        $objects = [];
        $objects[1] = "<< /Type /Catalog /Pages 2 0 R >>";
        $objects[3] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>";
        $objects[4] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>";

        $pageRefs = [];
        $objId = 5;
        foreach ($pages as $stream) {
            $pageObjId = $objId++;
            $contentObjId = $objId++;
            $pageRefs[] = "{$pageObjId} 0 R";
            $objects[$pageObjId] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 842 595] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents {$contentObjId} 0 R >>";
            $objects[$contentObjId] = "<< /Length " . strlen($stream) . " >>\nstream\n" . $stream . "endstream";
        }

        $objects[2] = "<< /Type /Pages /Kids [" . implode(' ', $pageRefs) . "] /Count " . count($pageRefs) . " >>";
        ksort($objects);

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $id => $content) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$content}\nendobj\n";
        }

        $xrefPos = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objects) + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\nstartxref\n{$xrefPos}\n%%EOF";
        return $pdf;
    }
}

$pdfGen = new SimpleNativePdf($subtitle, count($books));
if (empty($books)) {
    $pdfGen->addRow(0, ['kode_buku' => '-', 'judul' => 'Tidak ada data buku sesuai filter', 'penulis' => '-', 'kategori' => '-', 'tahun_terbit' => 0, 'penerbit' => '-']);
} else {
    foreach ($books as $i => $book) {
        $pdfGen->addRow($i + 1, $book);
    }
}
$pdfBytes = $pdfGen->output();

$slug = $kategori !== '' ? '_' . preg_replace('/[^a-zA-Z0-9]/', '_', $kategori) : '';
$filename = 'Laporan_Buku' . $slug . '_' . date('Ymd_His') . '.pdf';
$disposition = ($mode === 'inline') ? 'inline' : 'attachment';

if (ob_get_length()) {
    ob_end_clean();
}

header('Content-Type: application/pdf');
header('Content-Disposition: ' . $disposition . '; filename="' . $filename . '"');
header('Content-Length: ' . strlen($pdfBytes));
header('Cache-Control: max-age=0');

echo $pdfBytes;
exit;
