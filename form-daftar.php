<?php
require_once __DIR__ . '/includes/layout.php';

$data = [];
$err = [];
$dibuka = pendaftaran_dibuka();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    if (!$dibuka) {
        redirect('form-daftar.php');
    }
    $data = data_siswa_dari_post();
    $err = validasi_siswa($data);
    if (!$err) {
        try {
            $id = simpan_siswa($data);
            session_regenerate_id(true);
            $_SESSION['siswa_id'] = $id;
            flash('Pendaftaran berhasil. Catat nomor pendaftaran Anda: ' . siswa($id)['nomor'] . '. Lanjutkan dengan mengunggah berkas.');
            redirect('status.php');
        } catch (AturanDilanggar $e) {
            $err['nisn'] = $e->getMessage();
        }
    }
}

halaman_awal('Formulir Pendaftaran');
echo '<div class="sempit"><h1>Formulir pendaftaran</h1>';
if ($dibuka) {
    echo '<p>Semua isian wajib diisi.</p>';
    form_siswa($data, $err, 'Kirim pendaftaran');
} else {
    echo '<p class="notice peringatan">Pendaftaran sedang ditutup.</p>';
}
echo '</div>';
halaman_akhir();
