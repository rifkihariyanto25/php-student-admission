<?php
require_once __DIR__ . '/../includes/siswa.php';
wajib_login();
catat('ekspor CSV');

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="pendaftar-' . date('Y-m-d') . '.csv"');
$f = fopen('php://output', 'w');
fwrite($f, "\xEF\xBB\xBF");
$kolom = ['nomor', 'nama', 'nisn', 'tempat_lahir', 'tanggal_lahir', 'jenis_kelamin', 'agama', 'alamat', 'telepon', 'nama_wali', 'sekolah_asal', 'nilai', 'jurusan', 'status', 'daftar_ulang'];
fputcsv($f, $kolom, ',', '"', '');
foreach (semua('SELECT s.*, j.nama AS jurusan FROM calon_siswa s LEFT JOIN jurusan j ON j.id = s.jurusan_id ORDER BY s.id') as $s) {
    fputcsv($f, array_map(fn ($k) => sel_csv($s[$k]), $kolom), ',', '"', '');
}
