<?php
require_once __DIR__ . '/../includes/layout.php';
wajib_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    proses(function () {
        if (in_array(input('aksi'), ['buka', 'tutup'], true)) {
            $buka = input('aksi') === 'buka';
            atur_pendaftaran($buka);
            catat($buka ? 'buka pendaftaran' : 'tutup pendaftaran');
            return $buka ? 'Pendaftaran dibuka.' : 'Pendaftaran ditutup. Formulir peserta sekarang terkunci.';
        }
        $n = jalankan_seleksi();
        catat('seleksi', $n . ' diterima');
        return 'Seleksi selesai. ' . $n . ' siswa diterima. Periksa hasilnya, lalu umumkan di Pengaturan.';
    }, 'index.php');
}

$jumlah = array_column(semua('SELECT status, COUNT(*) AS n FROM calon_siswa GROUP BY status'), 'n', 'status');
$perJurusan = semua("SELECT j.nama, j.kuota, COUNT(s.id) AS peminat, COALESCE(SUM(s.status = 'diterima'), 0) AS diterima, COALESCE(SUM(s.daftar_ulang IS NOT NULL), 0) AS ulang
    FROM jurusan j LEFT JOIN calon_siswa s ON s.jurusan_id = j.id GROUP BY j.id ORDER BY j.nama");
$p = pengaturan();

halaman_awal('Ringkasan', '../');
?>
<h1>Ringkasan pendaftaran</h1>
<?php $dibuka = pendaftaran_dibuka(); ?>
<section class="kartu saklar">
    <div>
        <h2>Pendaftaran <?= $dibuka ? 'dibuka' : 'ditutup' ?></h2>
        <p class="mb-0"><?= $dibuka ? 'Calon siswa dapat mengisi dan mengirim formulir.' : 'Formulir peserta terkunci dan tidak dapat dikirim.' ?> Pengumuman <?= $p['diumumkan'] ? 'sudah' : 'belum' ?> ditampilkan.</p>
    </div>
    <form method="post" data-konfirmasi="<?= $dibuka ? 'Tutup pendaftaran sekarang? Peserta tidak dapat mengirim formulir sampai dibuka lagi.' : 'Buka pendaftaran sekarang? Jadwal yang sudah lewat atau belum dimulai akan dikosongkan.' ?>">
        <?= csrf_field() ?><input type="hidden" name="aksi" value="<?= $dibuka ? 'tutup' : 'buka' ?>">
        <button type="submit" class="btn <?= $dibuka ? 'btn-bahaya' : 'btn-utama' ?>"><?= $dibuka ? 'Tutup pendaftaran' : 'Buka pendaftaran' ?></button>
    </form>
</section>
<div class="angka">
    <a href="list-siswa.php"><strong><?= array_sum($jumlah) ?></strong>Semua pendaftar</a>
    <?php foreach (STATUS as $k => $v): ?><a href="list-siswa.php?status=<?= $k ?>"><strong><?= (int) ($jumlah[$k] ?? 0) ?></strong><?= e($v) ?></a><?php endforeach; ?>
</div>
<h2>Per jurusan</h2>
<div class="row g-3 mb-4">
    <?php foreach ($perJurusan as $j): $persen = $j['kuota'] > 0 ? min(100, (int) round($j['diterima'] / $j['kuota'] * 100)) : 0; ?>
        <div class="col-md-6 col-xl-4"><section class="kartu h-100 mb-0">
            <h3><?= e($j['nama']) ?></h3>
            <p class="mb-2"><strong><?= (int) $j['diterima'] ?></strong> dari <?= (int) $j['kuota'] ?> kursi terisi</p>
            <div class="progress" role="progressbar" aria-label="Kursi terisi <?= e($j['nama']) ?>" aria-valuenow="<?= $persen ?>" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar" style="width:<?= $persen ?>%"></div></div>
            <p class="mt-2 mb-0 redup"><?= (int) $j['peminat'] ?> peminat, <?= (int) $j['ulang'] ?> sudah daftar ulang</p>
        </section></div>
    <?php endforeach; ?>
</div>
<section class="kartu">
    <h2>Seleksi otomatis</h2>
    <p>Siswa berstatus Berkas lengkap diurutkan per jurusan menurut nilai rapor. Yang masuk kuota menjadi Diterima, sisanya Cadangan.</p>
    <form method="post" data-konfirmasi="Jalankan seleksi sekarang? Status Diterima dan Cadangan akan dihitung ulang."><?= csrf_field() ?><button type="submit" class="btn">Jalankan seleksi</button></form>
</section>
<p class="aksi"><a class="btn btn-garis" href="form-daftar.php">Tambah pendaftar</a><a class="btn btn-garis" href="ekspor.php">Unduh data (CSV)</a></p>
<?php halaman_akhir(); ?>
