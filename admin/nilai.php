<?php
require_once __DIR__ . '/../includes/layout.php';
wajib_guru();
$jurusan = jurusan_guru();
$id = (int) ambil('id');

try {
    $s = siswa_untuk_guru($id, $jurusan);
} catch (AturanDilanggar $e) {
    flash('Gagal: ' . $e->getMessage());
    redirect('guru.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    proses(function () use ($id, $jurusan) {
        usulkan($id, input('usulan'), input('nilai_tes'), input('catatan'), $_SESSION['username'], $jurusan);
        catat('usulan ' . input('usulan'), siswa($id)['nomor']);
        return 'Usulan dikirim ke superadmin.';
    }, 'nilai.php?id=' . $id);
}

$berkas = berkas_siswa($id);
halaman_awal('Penilaian tes', '../');
?>
<h1><?= e($s['nama']) ?></h1>
<div class="row g-3">
    <div class="col-xl-7">
        <section class="kartu"><h2>Data</h2><?php ringkasan_data($s); ?></section>
        <section class="kartu"><h2>Berkas</h2><ul class="berkas">
            <?php foreach (JENIS_BERKAS as $jenis => $label): ?>
                <li><?= e($label) ?>: <?php if (isset($berkas[$jenis])): ?><a href="../berkas.php?id=<?= (int) $berkas[$jenis]['id'] ?>" target="_blank" rel="noopener">Buka</a><?php else: ?>belum diunggah<?php endif; ?></li>
            <?php endforeach; ?>
        </ul></section>
    </div>
    <div class="col-xl-5">
        <?php if (!$s['tes_jadwal']): ?>
            <section class="kartu"><h2>Hasil tes</h2><p>Siswa ini belum dipanggil tes.</p><a class="btn" href="guru.php">Panggil dari daftar</a></section>
        <?php else: ?>
            <form method="post" class="form kartu">
                <h2>Hasil tes</h2>
                <p><?= e(waktu($s['tes_jadwal'])) ?>, <?= e($s['tes_tempat']) ?></p>
                <?= csrf_field() ?>
                <label for="nilai_tes">Nilai tes (boleh kosong)</label>
                <input type="text" id="nilai_tes" name="nilai_tes" inputmode="decimal" maxlength="6" value="<?= $s['nilai_tes'] === null ? '' : e(nilai_tampil($s['nilai_tes'])) ?>">
                <span class="judul-isian" id="usul">Usulan hasil</span>
                <div role="radiogroup" aria-labelledby="usul" class="pilihan-baris">
                    <?php foreach (['diterima', 'ditolak'] as $u): ?>
                        <label class="pilihan"><input type="radio" name="usulan" value="<?= $u ?>" required<?= $s['usulan'] === $u ? ' checked' : '' ?>> <?= STATUS[$u] ?></label>
                    <?php endforeach; ?>
                </div>
                <label for="catatan">Catatan untuk superadmin (tidak dilihat siswa)</label>
                <textarea id="catatan" name="catatan" rows="3" maxlength="500"><?= e($s['usulan_catatan']) ?></textarea>
                <button type="submit" class="btn btn-utama">Kirim usulan</button>
            </form>
        <?php endif; ?>
    </div>
</div>
<p class="aksi"><a class="btn btn-garis" href="guru.php">Kembali ke daftar</a></p>
<?php halaman_akhir(); ?>
