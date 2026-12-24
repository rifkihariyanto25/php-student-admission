<?php
require_once __DIR__ . '/includes/layout.php';

$id = sudah_login() && ambil('id') !== '' ? (int) ambil('id') : (int) ($_SESSION['siswa_id'] ?? 0);
$s = $id ? siswa($id) : null;
if (!$s || !boleh_lihat($id)) {
    redirect('cek-status.php');
}
$status = status_tampil($s);
halaman_awal('Bukti Pendaftaran');
?>
<div class="sempit kartu">
    <h1>Bukti pendaftaran siswa baru</h1>
    <p>SMK Raden Umar Said Kudus</p>
    <?php ringkasan_data($s); ?>
    <p>Status per <?= tanggal(date('Y-m-d')) ?>: <?= lencana($status) ?></p>
    <p class="aksi tanpa-cetak">
        <button type="button" class="btn" data-cetak hidden>Cetak atau simpan PDF</button>
        <a class="btn btn-garis" href="<?= sudah_login() && ambil('id') !== '' ? 'admin/detail.php?id=' . $id : 'status.php' ?>">Kembali</a>
    </p>
</div>
<?php halaman_akhir(); ?>
