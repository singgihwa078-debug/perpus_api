<?php
require_once __DIR__ . '/../config/auth.php';
requireAuth();

if (!class_exists('ZipArchive')) {
    die('Ekstensi PHP ZipArchive tidak aktif. Aktifkan extension=zip pada php.ini di XAMPP.');
}

$search   = trim($_GET['q'] ?? '');
$kategori = trim($_GET['kategori'] ?? '');
$sort     = $_GET['sort'] ?? 'terbaru_input';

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

function xmlEscape($str) {
    $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', (string)$str);
    if ($clean === null) {
        $clean = (string)$str;
    }
    return htmlspecialchars($clean, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

function colLetter($index) {
    $letter = '';
    while ($index >= 0) {
        $letter = chr($index % 26 + 65) . $letter;
        $index = intval($index / 26) - 1;
    }
    return $letter;
}

$filterDesc = [];
if ($kategori !== '') $filterDesc[] = "Kategori: {$kategori}";
if ($search !== '')   $filterDesc[] = "Kata Kunci: \"{$search}\"";
$subTitle = empty($filterDesc) ? "Semua Koleksi Buku" : implode(" | ", $filterDesc);

$rowsXml = '';
$rowsXml .= '<row r="1" ht="24" customHeight="1"><c r="A1" t="inlineStr" s="1"><is><t>LAPORAN DATA KOLEKSI BUKU PERPUSTAKAAN</t></is></c></row>';
$rowsXml .= '<row r="2" ht="18" customHeight="1"><c r="A2" t="inlineStr" s="2"><is><t>Filter: ' . xmlEscape($subTitle) . ' | Dicetak: ' . xmlEscape(date('d-m-Y H:i:s')) . ' WIB | Total: ' . count($books) . ' Buku</t></is></c></row>';

$headers = ['No', 'Kode Buku', 'Judul Buku', 'Penulis', 'Kategori', 'Tahun Terbit', 'Penerbit'];
$rowsXml .= '<row r="4" ht="22" customHeight="1">';
foreach ($headers as $cIdx => $hText) {
    $rowsXml .= '<c r="' . colLetter($cIdx) . '4" t="inlineStr" s="3"><is><t>' . xmlEscape($hText) . '</t></is></c>';
}
$rowsXml .= '</row>';

$rowNum = 5;
if (empty($books)) {
    $rowsXml .= '<row r="5" ht="22" customHeight="1">';
    for ($cIdx = 0; $cIdx < 7; $cIdx++) {
        $cellRef = colLetter($cIdx) . '5';
        $val = ($cIdx === 0) ? 'Tidak ada data buku sesuai filter.' : '';
        $rowsXml .= '<c r="' . $cellRef . '" t="inlineStr" s="5"><is><t>' . xmlEscape($val) . '</t></is></c>';
    }
    $rowsXml .= '</row>';
    $mergeEmpty = '<mergeCell ref="A5:G5"/>';
    $mergeCount = 3;
} else {
    foreach ($books as $idx => $b) {
        $vals = [
            ['type' => 'n', 'val' => $idx + 1],
            ['type' => 's', 'val' => $b['kode_buku']],
            ['type' => 's', 'val' => $b['judul']],
            ['type' => 's', 'val' => $b['penulis']],
            ['type' => 's', 'val' => $b['kategori']],
            ['type' => 'n', 'val' => (int)$b['tahun_terbit']],
            ['type' => 's', 'val' => $b['penerbit']],
        ];
        $rowsXml .= '<row r="' . $rowNum . '" ht="20" customHeight="1">';
        foreach ($vals as $cIdx => $cell) {
            $cellRef = colLetter($cIdx) . $rowNum;
            $styleId = ($cIdx === 0 || $cIdx === 1 || $cIdx === 5) ? '5' : '4';
            if ($cell['type'] === 'n') {
                $rowsXml .= '<c r="' . $cellRef . '" s="' . $styleId . '"><v>' . $cell['val'] . '</v></c>';
            } else {
                $rowsXml .= '<c r="' . $cellRef . '" t="inlineStr" s="' . $styleId . '"><is><t>' . xmlEscape($cell['val']) . '</t></is></c>';
            }
        }
        $rowsXml .= '</row>';
        $rowNum++;
    }
    $mergeEmpty = '';
    $mergeCount = 2;
}

$sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
    <cols>
        <col min="1" max="1" width="6" customWidth="1"/>
        <col min="2" max="2" width="14" customWidth="1"/>
        <col min="3" max="3" width="44" customWidth="1"/>
        <col min="4" max="4" width="24" customWidth="1"/>
        <col min="5" max="5" width="24" customWidth="1"/>
        <col min="6" max="6" width="15" customWidth="1"/>
        <col min="7" max="7" width="26" customWidth="1"/>
    </cols>
    <sheetData>' . $rowsXml . '</sheetData>
    <mergeCells count="' . $mergeCount . '">
        <mergeCell ref="A1:G1"/>
        <mergeCell ref="A2:G2"/>' . $mergeEmpty . '
    </mergeCells>
</worksheet>';

$stylesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
    <fonts count="4">
        <font><sz val="11"/><name val="Calibri"/></font>
        <font><b/><sz val="14"/><color rgb="FF0F172A"/><name val="Calibri"/></font>
        <font><i/><sz val="10"/><color rgb="FF475569"/><name val="Calibri"/></font>
        <font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>
    </fonts>
    <fills count="3">
        <fill><patternFill patternType="none"/></fill>
        <fill><patternFill patternType="gray125"/></fill>
        <fill><patternFill patternType="solid"><fgColor rgb="FF1E3A8A"/><bgColor indexed="64"/></patternFill></fill>
    </fills>
    <borders count="2">
        <border><left/><right/><top/><bottom/><diagonal/></border>
        <border>
            <left style="thin"><color rgb="FFCBD5E1"/></left>
            <right style="thin"><color rgb="FFCBD5E1"/></right>
            <top style="thin"><color rgb="FFCBD5E1"/></top>
            <bottom style="thin"><color rgb="FFCBD5E1"/></bottom>
        </border>
    </borders>
    <cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>
    <cellXfs count="6">
        <xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>
        <xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0"/>
        <xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0"/>
        <xf numFmtId="0" fontId="3" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
        <xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>
        <xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
    </cellXfs>
</styleSheet>';

$contentTypesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
    <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
    <Default Extension="xml" ContentType="application/xml"/>
    <Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
    <Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
    <Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>
</Types>';

$relsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
    <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
</Relationships>';

$workbookXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
    <sheets><sheet name="Data Buku" sheetId="1" r:id="rId1"/></sheets>
</workbook>';

$workbookRelsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
    <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>
    <Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>
</Relationships>';

$tmpFile = tempnam(sys_get_temp_dir(), 'xlsx_');
$zip = new ZipArchive();
if ($zip->open($tmpFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
    @unlink($tmpFile);
    http_response_code(500);
    die('Gagal membuat file arsip Excel (.xlsx).');
}
$zip->addFromString('[Content_Types].xml', $contentTypesXml);
$zip->addFromString('_rels/.rels', $relsXml);
$zip->addFromString('xl/workbook.xml', $workbookXml);
$zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRelsXml);
$zip->addFromString('xl/styles.xml', $stylesXml);
$zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
$zip->close();

$slug = $kategori !== '' ? '_' . preg_replace('/[^a-zA-Z0-9]/', '_', $kategori) : '';
$filename = 'Laporan_Buku' . $slug . '_' . date('Ymd_His') . '.xlsx';

if (ob_get_length()) {
    ob_end_clean();
}

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . filesize($tmpFile));
header('Cache-Control: max-age=0');

readfile($tmpFile);
@unlink($tmpFile);
exit;
