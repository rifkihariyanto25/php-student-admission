<?php
require_once __DIR__ . '/../includes/layout.php';
wajib_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    proses(function () {
        if (input('aksi') === 'jurusan') {
            $nama = input('nama');
            $kuota = filter_var(input('kuota'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 10000]]);
            $id = (int) input('id');
            if ($nama === '' || mb_strlen($nama) > 64 || $kuota === false) {
                throw new AturanDilanggar('Isi nama jurusan dan kuota yang benar.');
            }
            if (baris('SELECT 1 FROM jurusan WHERE nama = ? AND id <> ?', [$nama, $id])) {
                throw new AturanDilanggar('Nama jurusan sudah ada.');
            }
            $id ? jalankan('UPDATE jurusan SET nama = ?, kuota = ?, aktif = ? WHERE id = ?', [$nama, $kuota, input('aktif') === '1' ? 1 : 0, $id])
                : jalankan('INSERT INTO jurusan (nama, kuota) VALUES (?, ?)', [$nama, $kuota]);
            catat('simpan jurusan', $nama . ' kuota ' . $kuota);
            return 'Jurusan disimpan.';
        }
        $buka = input('buka') ?: null;
        $tutup = input('tutup') ?: null;
        foreach ([$buka, $tutup] as $t) {
            if ($t !== null && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $t)) {
                throw new AturanDilanggar('Tanggal tidak sah.');
            }
        }
        if ($buka && $tutup && $tutup < $buka) {
            throw new AturanDilanggar('Tanggal tutup tidak boleh sebelum tanggal buka.');
        }
        jalankan('UPDATE pengaturan SET buka = ?, tutup = ?, diumumkan = ?, daftar_publik = ?, info_daftar_ulang = ? WHERE id = 1',
            [$buka, $tutup, input('diumumkan') === '1' ? 1 : 0, input('daftar_publik') === '1' ? 1 : 0, mb_substr(input('info_daftar_ulang'), 0, 1000)]);
        catat('simpan pengaturan', 'pengumuman ' . (input('diumumkan') === '1' ? 'ya' : 'tidak'));
        return 'Pengaturan disimpan.';
    }, 'pengaturan.php');
}

$p = pengaturan();
$centang = fn ($v) => $v ? ' checked' : '';
halaman_awal('Pengaturan', '../');
?>
<div class="sempit">
    <h1>Pengaturan</h1>
    <form method="post" class="form kartu">
        <?= csrf_field() ?>
        <label for="buka">Pendaftaran dibuka tanggal</label><input type="date" id="buka" name="buka" value="<?= e($p['buka']) ?>">
        <label for="tutup">Ditutup tanggal</label><input type="date" id="tutup" name="tutup" value="<?= e($p['tutup']) ?>">
        <small>Kosongkan keduanya jika pendaftaran selalu dibuka. Untuk menutup seketika, gunakan tombol di halaman Ringkasan.</small>
        <label class="pilihan"><input type="checkbox" name="diumumkan" value="1"<?= $centang($p['diumumkan']) ?>> Umumkan hasil seleksi</label>
        <label class="pilihan"><input type="checkbox" name="daftar_publik" value="1"<?= $centang($p['daftar_publik']) ?>> Tampilkan daftar nama pendaftar ke publik</label>
        <label for="info_daftar_ulang">Petunjuk daftar ulang untuk siswa yang diterima</label>
        <textarea id="info_daftar_ulang" name="info_daftar_ulang" rows="4" maxlength="1000"><?= e($p['info_daftar_ulang']) ?></textarea>
        <button type="submit" class="btn btn-utama">Simpan pengaturan</button>
    </form>
    <h2>Jurusan dan kuota</h2>
    <?php foreach ([...daftar_jurusan(false), ['id' => 0, 'nama' => '', 'kuota' => '', 'aktif' => 1]] as $j): ?>
        <form method="post" class="saring kartu">
            <?= csrf_field() ?><input type="hidden" name="aksi" value="jurusan"><input type="hidden" name="id" value="<?= (int) $j['id'] ?>">
            <label><?= $j['id'] ? 'Nama jurusan' : 'Jurusan baru' ?> <input type="text" name="nama" maxlength="64" required value="<?= e($j['nama']) ?>"></label>
            <label>Kuota <input type="number" name="kuota" min="0" max="10000" required value="<?= e($j['kuota']) ?>"></label>
            <?php if ($j['id']): ?><label class="pilihan"><span><input type="checkbox" name="aktif" value="1"<?= $centang($j['aktif']) ?>> Aktif</span></label><?php endif; ?>
            <button type="submit" class="btn btn-garis"><?= $j['id'] ? 'Simpan' : 'Tambah' ?></button>
        </form>
    <?php endforeach; ?>
</div>
<?php halaman_akhir(); ?>
