<?php
require_once __DIR__ . '/../includes/layout.php';
wajib_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    proses(fn () => 'Seleksi selesai. ' . jalankan_seleksi() . ' siswa diterima. Periksa hasilnya, lalu umumkan di Pengaturan.', 'index.php');
}

$jumlah = array_column(semua('SELECT status, COUNT(*) AS n FROM calon_siswa GROUP BY status'), 'n', 'status');
$perJurusan = semua("SELECT j.nama, j.kuota, COUNT(s.id) AS peminat, COALESCE(SUM(s.status = 'diterima'), 0) AS diterima, COALESCE(SUM(s.daftar_ulang IS NOT NULL), 0) AS ulang
    FROM jurusan j LEFT JOIN calon_siswa s ON s.jurusan_id = j.id GROUP BY j.id ORDER BY j.nama");
$p = pengaturan();

halaman_awal('Ringkasan', '../');
?>
<h1>Ringkasan pendaftaran</h1>
<p>Pendaftaran <?= pendaftaran_dibuka() ? 'dibuka' : 'ditutup' ?>. Pengumuman <?= $p['diumumkan'] ? 'sudah' : 'belum' ?> ditampilkan.</p>
<div class="angka">
    <a href="list-siswa.php"><strong><?= array_sum($jumlah) ?></strong>Semua pendaftar</a>
    <?php foreach (STATUS as $k => $v): ?><a href="list-siswa.php?status=<?= $k ?>"><strong><?= (int) ($jumlah[$k] ?? 0) ?></strong><?= e($v) ?></a><?php endforeach; ?>
</div>
<h2>Per jurusan</h2>
<div class="tabel"><table>
    <thead><tr><th>Jurusan</th><th>Peminat</th><th>Kuota</th><th>Diterima</th><th>Daftar ulang</th></tr></thead>
    <tbody><?php foreach ($perJurusan as $j): ?><tr><td><?= e($j['nama']) ?></td><td><?= (int) $j['peminat'] ?></td><td><?= (int) $j['kuota'] ?></td><td><?= (int) $j['diterima'] ?></td><td><?= (int) $j['ulang'] ?></td></tr><?php endforeach; ?></tbody>
</table></div>
<section class="kartu">
    <h2>Seleksi otomatis</h2>
    <p>Siswa berstatus Berkas lengkap diurutkan per jurusan menurut nilai rapor. Yang masuk kuota menjadi Diterima, sisanya Cadangan.</p>
    <form method="post" data-konfirmasi="Jalankan seleksi sekarang? Status Diterima dan Cadangan akan dihitung ulang."><?= csrf_field() ?><button type="submit" class="btn">Jalankan seleksi</button></form>
</section>
<p class="aksi"><a class="btn btn-garis" href="form-daftar.php">Tambah pendaftar</a><a class="btn btn-garis" href="ekspor.php">Unduh data (CSV)</a></p>
<?php halaman_akhir(); ?>
