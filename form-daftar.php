<?php
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/siswa.php';

$data = [];
$err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $data = data_siswa_dari_post();
    $err = validasi_siswa($data);
    if (!$err) {
        simpan_siswa($db, $data);
        flash('Pendaftaran siswa baru berhasil.');
        redirect('index.php');
    }
}

halaman_awal('Formulir Pendaftaran');
echo '<h1>Formulir Pendaftaran</h1>';
form_siswa($data, $err, 'Daftar');
halaman_akhir();
