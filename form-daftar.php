<?php
require_once __DIR__ . '/includes/layout.php';

$data = [];
$err = [];
$dibuka = pendaftaran_dibuka();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    if (!$dibuka) {
        flash('Gagal: pendaftaran sudah ditutup. Data Anda belum terkirim.');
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
    $p = pengaturan();
    $mulai = !$p['ditutup'] && $p['buka'] && date('Y-m-d') < $p['buka'];
    echo '<div class="notice peringatan" role="alert"><strong>Formulir pendaftaran sudah ditutup.</strong> ';
    echo $mulai ? 'Pendaftaran dibuka mulai ' . tanggal($p['buka']) . '.' : 'Isian dan tombol kirim tidak dapat digunakan.';
    echo ' Sudah mendaftar? <a href="cek-status.php">Cek status pendaftaran</a>.</div>';
    form_siswa([], [], 'Pendaftaran ditutup', true, true);
}
echo '</div>';
halaman_akhir();
