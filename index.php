<?php
require_once __DIR__ . '/includes/layout.php';
$p = pengaturan();
$dibuka = pendaftaran_dibuka();
$jurusan = daftar_jurusan();
halaman_awal('Pendaftaran Siswa Baru');
?>
<section class="hero">
    <h1>Daftar ke SMK Raden Umar Said Kudus</h1>
    <p><?php if (!$dibuka): ?>Pendaftaran sedang ditutup.<?php elseif ($p['tutup']): ?>Pendaftaran dibuka sampai <?= tanggal($p['tutup']) ?>.<?php else: ?>Pendaftaran sedang dibuka.<?php endif; ?>
        <?php if (!$dibuka && $p['buka'] && date('Y-m-d') < $p['buka']): ?> Dibuka mulai <?= tanggal($p['buka']) ?>.<?php endif; ?></p>
    <p class="aksi">
        <?php if ($dibuka): ?><a class="btn" href="form-daftar.php">Daftar sekarang</a><?php endif; ?>
        <a class="btn btn-garis" href="cek-status.php">Sudah daftar? Cek status</a>
    </p>
</section>
<section class="kartu">
    <h2>Cara mendaftar</h2>
    <ol class="langkah">
        <li>Isi formulir. Siapkan NISN dan nilai rapor.</li>
        <li>Catat nomor pendaftaran, lalu unggah foto ijazah, kartu keluarga, akta, dan pas foto.</li>
        <li>Panitia memeriksa berkas. Pantau lewat menu Cek status.</li>
        <li>Lihat pengumuman, lalu daftar ulang jika diterima.</li>
    </ol>
</section>
<?php if ($jurusan): ?>
    <h2>Jurusan dan daya tampung</h2>
    <div class="tabel"><table>
        <thead><tr><th>Jurusan</th><th>Daya tampung</th></tr></thead>
        <tbody><?php foreach ($jurusan as $j): ?><tr><td><?= e($j['nama']) ?></td><td><?= (int) $j['kuota'] ?> siswa</td></tr><?php endforeach; ?></tbody>
    </table></div>
<?php endif; ?>
<?php halaman_akhir(); ?>
