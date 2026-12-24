<?php
require_once __DIR__ . '/../includes/layout.php';
wajib_login();

$data = [];
$err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $data = data_siswa_dari_post();
    $err = validasi_siswa($data, false);
    if (!$err) {
        $id = simpan_siswa($data);
        catat('tambah pendaftar', siswa($id)['nomor']);
        flash('Pendaftar berhasil ditambahkan.');
        redirect('detail.php?id=' . $id);
    }
}

halaman_awal('Tambah pendaftar', '../');
echo '<h1>Tambah pendaftar</h1>';
form_siswa($data, $err, 'Simpan', false);
halaman_akhir();
