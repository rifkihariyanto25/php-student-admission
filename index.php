<?php
require_once __DIR__ . '/includes/layout.php';
$p = pengaturan();
$dibuka = pendaftaran_dibuka();
$jurusan = daftar_jurusan();
halaman_awal('Pendaftaran Siswa Baru');
?>
<section class="hero row g-4 g-lg-5 align-items-center">
    <div class="col-lg-7">
        <h1>Daftar ke SMK Raden Umar Said Kudus</h1>
        <p class="pengantar">Isi formulir, unggah berkas, dan pantau hasil seleksi dari ponsel atau komputer.</p>
        <p class="aksi">
            <?php if ($dibuka): ?><a class="btn btn-aksen btn-besar" href="form-daftar.php">Daftar sekarang</a><?php endif; ?>
            <a class="btn btn-terang btn-besar" href="cek-status.php">Sudah daftar? Cek status</a>
        </p>
    </div>
    <div class="col-lg-5">
        <div class="papan">
            <p class="papan-status <?= $dibuka ? 'buka' : 'tutup' ?>"><?php if (!$dibuka): ?>Pendaftaran ditutup<?php else: ?>Pendaftaran dibuka<?php endif; ?></p>
            <?php if ($dibuka && $p['tutup']): ?><p>Sampai <?= tanggal($p['tutup']) ?></p>
            <?php elseif (!$dibuka && $p['buka'] && date('Y-m-d') < $p['buka']): ?><p>Dibuka mulai <?= tanggal($p['buka']) ?></p><?php endif; ?>
            <?php if ($jurusan): ?>
                <h2>Jurusan dan daya tampung</h2>
                <ul class="daftar-jurusan">
                    <?php foreach ($jurusan as $j): ?><li><span><?= e($j['nama']) ?></span><strong><?= (int) $j['kuota'] ?> siswa</strong></li><?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</section>
<section class="bagian">
    <h2>Alur penerimaan</h2>
    <ol class="alur row g-3">
        <?php foreach ([
            'Isi formulir' => 'Siapkan NISN dan nilai rata-rata rapor. Anda langsung mendapat nomor pendaftaran.',
            'Unggah berkas' => 'Foto atau PDF, maksimal 2 MB per berkas.',
            'Tunggu pemeriksaan' => 'Panitia memeriksa berkas. Jika ada yang kurang, catatannya muncul di Cek status.',
            'Ikut tes jurusan' => 'Guru jurusan menjadwalkan tes. Waktu dan tempatnya muncul di Cek status.',
            'Lihat hasil' => 'Hasil diumumkan serentak. Jika diterima, lakukan daftar ulang di sekolah.',
        ] as $judul => $isi): ?>
            <li class="col-md-6 col-lg"><div class="kartu h-100"><h3><?= e($judul) ?></h3><p><?= e($isi) ?></p></div></li>
        <?php endforeach; ?>
    </ol>
</section>
<section class="bagian kartu row g-3 align-items-center mx-0">
    <div class="col-md-5"><h2>Siapkan berkas ini</h2><p class="mb-0">Difoto dengan jelas, seluruh halaman terlihat.</p></div>
    <ul class="col-md-7 daftar-berkas">
        <?php foreach (JENIS_BERKAS as $label): ?><li><?= e($label) ?></li><?php endforeach; ?>
    </ul>
</section>
<?php halaman_akhir(); ?>
