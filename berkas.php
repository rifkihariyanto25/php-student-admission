<?php
require_once __DIR__ . '/includes/siswa.php';

// Hanya panitia, guru jurusan terkait, atau pemilik berkas yang boleh membuka.
$b = baris('SELECT * FROM berkas WHERE id = ?', [(int) ambil('id')]);
if (!$b || !boleh_lihat((int) $b['siswa_id'])) {
    http_response_code(404);
    die('Berkas tidak ditemukan.');
}
$lokasi = folder_berkas() . '/' . basename($b['file']);
if (!is_file($lokasi) || !isset(TIPE_BERKAS[$b['mime']])) {
    http_response_code(404);
    die('Berkas tidak ditemukan.');
}
header('Content-Type: ' . $b['mime']);
header('Content-Length: ' . filesize($lokasi));
header('Content-Disposition: inline; filename="' . $b['jenis'] . '.' . strtolower(TIPE_BERKAS[$b['mime']]) . '"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
readfile($lokasi);
