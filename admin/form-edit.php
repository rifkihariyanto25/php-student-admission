<?php
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/siswa.php';
wajib_login();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$data = $id ? mysqli_fetch_assoc(mysqli_execute_query($db, 'SELECT * FROM calon_siswa WHERE id = ?', [$id])) : null;
if (!$data) {
    http_response_code(404);
    die('Data tidak ditemukan.');
}
$data['agama'] = normalisasi_agama($data['agama']);

$err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $data = data_siswa_dari_post();
    $err = validasi_siswa($data);
    if (!$err) {
        simpan_siswa($db, $data, $id);
        flash('Perubahan disimpan.');
        redirect('list-siswa.php');
    }
}

halaman_awal('Edit Pendaftar', '../');
echo '<h1>Edit Pendaftar</h1>';
form_siswa($data, $err, 'Simpan Perubahan');
halaman_akhir();
