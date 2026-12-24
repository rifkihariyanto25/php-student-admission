<?php
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/siswa.php';
wajib_login();

$data = [];
$err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $data = data_siswa_dari_post();
    $err = validasi_siswa($data);
    if (!$err) {
        simpan_siswa($db, $data);
        flash('Pendaftar berhasil ditambahkan.');
        redirect('list-siswa.php');
    }
}

halaman_awal('Tambah Pendaftar', '../');
echo '<h1>Tambah Pendaftar</h1>';
form_siswa($data, $err, 'Simpan');
halaman_akhir();
