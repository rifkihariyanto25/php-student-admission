<?php
require_once __DIR__ . '/includes/layout.php';

$err = '';
$nomor = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $nomor = input('nomor');
    try {
        $id = cari_pendaftar($nomor, input('tanggal_lahir'));
        session_regenerate_id(true);
        $_SESSION['siswa_id'] = $id;
        redirect('status.php');
    } catch (AturanDilanggar $e) {
        $err = $e->getMessage();
    }
}

halaman_awal('Cek status');
?>
<form method="post" class="form kartu kartu-masuk">
    <h1>Cek status pendaftaran</h1>
    <?= csrf_field() ?>
    <?php if ($err): ?><p class="notice salah" role="alert"><?= e($err) ?></p><?php endif; ?>
    <label for="nomor">Nomor pendaftaran</label>
    <small id="nomor-bantuan">Ada di bukti pendaftaran. Contoh format: PSB-<?= date('Y') ?>-0001</small>
    <input type="text" id="nomor" name="nomor" required maxlength="20" aria-describedby="nomor-bantuan" autocapitalize="characters" value="<?= e($nomor) ?>">
    <label for="tanggal_lahir">Tanggal lahir siswa</label>
    <input type="date" id="tanggal_lahir" name="tanggal_lahir" required>
    <button type="submit" class="btn btn-utama">Lihat status</button>
    <p>Lupa nomor pendaftaran? Hubungi panitia di sekolah.</p>
</form>
<?php halaman_akhir(); ?>
