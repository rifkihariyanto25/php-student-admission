<?php
require_once __DIR__ . '/../includes/layout.php';
wajib_login();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$data = $id ? siswa($id) : null;
if (!$data) {
    http_response_code(404);
    die('Data tidak ditemukan.');
}
$data['agama'] = normalisasi_agama($data['agama']);

$err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $data = data_siswa_dari_post();
    $err = validasi_siswa($data, false, $id);
    if (!$err) {
        simpan_siswa($data, $id);
        catat('edit pendaftar', siswa($id)['nomor']);
        flash('Perubahan disimpan.');
        redirect('detail.php?id=' . $id);
    }
}

halaman_awal('Edit Pendaftar', '../');
echo '<h1>Edit Pendaftar</h1>';
form_siswa($data, $err, 'Simpan perubahan', false);
halaman_akhir();
