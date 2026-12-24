<?php
require_once __DIR__ . '/includes/layout.php';

$id = (int) ($_SESSION['siswa_id'] ?? 0);
$data = $id ? siswa($id) : null;
if (!$data) {
    redirect('cek-status.php');
}
if (!boleh_diubah($data)) {
    flash('Data sudah diperiksa panitia dan tidak dapat diubah.');
    redirect('status.php');
}

$err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $data = data_siswa_dari_post();
    $err = validasi_siswa($data, true, $id);
    if (!$err) {
        try {
            simpan_siswa($data, $id);
            jalankan("UPDATE calon_siswa SET status = 'baru' WHERE id = ? AND status = 'perbaikan'", [$id]);
            flash('Perubahan disimpan.');
            redirect('status.php');
        } catch (AturanDilanggar $e) {
            $err['nisn'] = $e->getMessage();
        }
    }
}

halaman_awal('Perbaiki Data');
echo '<div class="sempit"><h1>Perbaiki data</h1>';
form_siswa($data, $err, 'Simpan perubahan');
echo '</div>';
halaman_akhir();
