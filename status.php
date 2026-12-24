<?php
require_once __DIR__ . '/includes/layout.php';

$id = (int) ($_SESSION['siswa_id'] ?? 0);
$s = $id ? siswa($id) : null;
if (!$s) {
    redirect('cek-status.php');
}

// Kiriman yang melebihi post_max_size datang tanpa isi sama sekali.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$_POST) {
    flash('Gagal: ukuran berkas maksimal 2 MB.');
    redirect('status.php');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (input('aksi') === 'keluar') {
        cek_csrf();
        unset($_SESSION['siswa_id']);
        redirect('index.php');
    }
    proses(function () use ($s) {
        if (!boleh_diubah($s)) {
            throw new AturanDilanggar('Berkas sudah diperiksa panitia dan tidak dapat diganti.');
        }
        simpan_berkas((int) $s['id'], input('jenis'), $_FILES['berkas'] ?? []);
        jalankan("UPDATE calon_siswa SET status = 'baru' WHERE id = ? AND status = 'perbaikan'", [$s['id']]);
        return 'Berkas tersimpan.';
    }, 'status.php');
}

$status = status_tampil($s);
$berkas = berkas_siswa($id);
$info = pengaturan()['info_daftar_ulang'];
halaman_awal('Status Pendaftaran');
?>
<div class="lebar-sedang">
    <h1>Halo, <?= e($s['nama']) ?></h1>
    <?php tahapan(['Daftar', 'Tes', 'Pengumuman', 'Daftar ulang'], $s['daftar_ulang'] && $status === 'diterima' ? 4 : ['baru' => 1, 'perbaikan' => 1, 'terverifikasi' => $s['tes_jadwal'] ? 2 : 1, 'diterima' => 3, 'cadangan' => 2, 'ditolak' => 2][$status]); ?>
    <section class="kartu kartu-status">
        <p>Nomor pendaftaran: <strong><?= e($s['nomor']) ?></strong></p>
        <p class="status-besar"><?= lencana($status) ?></p>
        <?php if ($status === 'perbaikan'): ?>
            <p class="notice peringatan">Catatan panitia: <?= e($s['catatan']) ?></p>
        <?php elseif ($status === 'baru'): ?>
            <p>Unggah semua berkas di bawah, lalu tunggu pemeriksaan panitia.</p>
        <?php elseif ($status === 'terverifikasi'): ?>
            <?php if ($s['tes_jadwal'] && !$s['usulan'] && $s['status'] === 'terverifikasi'): ?>
                <div class="notice peringatan"><strong>Anda dipanggil untuk tes jurusan <?= e($s['jurusan']) ?>.</strong><br>Waktu: <?= e(waktu($s['tes_jadwal'])) ?><br>Tempat: <?= e($s['tes_tempat']) ?><br>Bawa bukti pendaftaran.</div>
            <?php elseif ($s['tes_jadwal']): ?>
                <?php $jadwalUmum = pengaturan()['jadwal_umum']; ?>
                <p>Tes sudah tercatat. <?= $jadwalUmum ? 'Hasil diumumkan serentak pada <strong>' . e(waktu($jadwalUmum)) . '</strong> WIB.' : 'Hasil seleksi diumumkan serentak.' ?> Buka halaman ini lagi setelah pengumuman.</p>
            <?php else: ?>
                <p>Berkas sudah lengkap. Tunggu panggilan tes dari guru jurusan.</p>
            <?php endif; ?>
        <?php elseif ($status === 'cadangan'): ?>
            <p>Anda masuk daftar cadangan. Panitia akan menghubungi jika ada kursi kosong.</p>
        <?php elseif ($status === 'ditolak'): ?>
            <div class="hasil gagal"><h2>Mohon maaf, Anda belum diterima</h2><p>Terima kasih sudah mendaftar. Tetap semangat.</p></div>
        <?php else: ?>
            <div class="hasil lolos"><h2>Selamat, Anda diterima</h2><p>Jurusan <?= e($s['jurusan']) ?></p></div>
            <?php if ($s['daftar_ulang']): ?>
                <p>Daftar ulang sudah selesai pada <?= tanggal($s['daftar_ulang']) ?>.</p>
            <?php else: ?>
                <p>Segera daftar ulang.</p>
                <?php if ($info): ?><p><?= nl2br(e($info)) ?></p><?php endif; ?>
            <?php endif; ?>
        <?php endif; ?>
        <p class="aksi tanpa-cetak"><a class="btn" href="cetak.php">Cetak bukti pendaftaran</a></p>
    </section>

    <section class="kartu">
        <h2>Berkas</h2>
        <p>Foto JPG, PNG, atau PDF. Maksimal 2 MB per berkas. Pilih berkas, lalu tekan Unggah.</p>
        <ul class="berkas">
        <?php foreach (JENIS_BERKAS as $jenis => $label): ?>
            <li>
                <strong><?= e($label) ?></strong>
                <?php if (isset($berkas[$jenis])): ?><span class="lencana s-diterima">Sudah diunggah</span> <a href="berkas.php?id=<?= (int) $berkas[$jenis]['id'] ?>">Lihat</a><?php else: ?><span class="lencana">Belum diunggah</span><?php endif; ?>
                <?php if (boleh_diubah($s)): ?>
                    <form method="post" enctype="multipart/form-data">
                        <?= csrf_field() ?><input type="hidden" name="jenis" value="<?= $jenis ?>">
                        <input type="file" name="berkas" accept=".jpg,.jpeg,.png,.pdf" required aria-label="Berkas <?= e($label) ?>">
                        <button type="submit" class="btn btn-garis">Unggah<span class="visually-hidden"> <?= e($label) ?></span></button>
                    </form>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
        </ul>
    </section>

    <section class="kartu">
        <h2>Data yang dikirim</h2>
        <?php ringkasan_data($s); ?>
        <?php if (boleh_diubah($s)): ?><p class="aksi"><a class="btn btn-garis" href="ubah-data.php">Perbaiki data</a></p><?php endif; ?>
    </section>

    <form method="post" class="tanpa-cetak"><?= csrf_field() ?><input type="hidden" name="aksi" value="keluar"><button type="submit" class="btn btn-garis">Selesai dan keluar</button></form>
</div>
<?php halaman_akhir(); ?>
