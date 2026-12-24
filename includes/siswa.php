<?php
require_once __DIR__ . '/functions.php';

const KOLOM_SISWA = ['nama', 'alamat', 'jenis_kelamin', 'agama', 'sekolah_asal'];

function data_siswa_dari_post(): array
{
    $data = [];
    foreach (KOLOM_SISWA as $kolom) {
        $data[$kolom] = input($kolom);
    }
    return $data;
}

// Mengembalikan daftar kesalahan per kolom. Kosong berarti data valid.
function validasi_siswa(array $d): array
{
    $err = [];
    if (!preg_match("/^[\p{L}][\p{L} .,'-]{0,63}$/u", $d['nama'])) {
        $err['nama'] = 'Isi nama lengkap (huruf, spasi, titik; maksimal 64 karakter).';
    }
    if ($d['alamat'] === '' || mb_strlen($d['alamat']) > 255) {
        $err['alamat'] = 'Isi alamat (maksimal 255 karakter).';
    }
    if (!isset(DAFTAR_JENIS_KELAMIN[$d['jenis_kelamin']])) {
        $err['jenis_kelamin'] = 'Pilih jenis kelamin.';
    }
    if (!in_array($d['agama'], DAFTAR_AGAMA, true)) {
        $err['agama'] = 'Pilih agama.';
    }
    if ($d['sekolah_asal'] === '' || mb_strlen($d['sekolah_asal']) > 64) {
        $err['sekolah_asal'] = 'Isi asal sekolah (maksimal 64 karakter).';
    }
    return $err;
}

function simpan_siswa(mysqli $db, array $d, ?int $id = null): void
{
    $nilai = array_map(fn ($k) => $d[$k], KOLOM_SISWA);
    if ($id === null) {
        $sql = 'INSERT INTO calon_siswa (nama, alamat, jenis_kelamin, agama, sekolah_asal) VALUES (?, ?, ?, ?, ?)';
    } else {
        $sql = 'UPDATE calon_siswa SET nama=?, alamat=?, jenis_kelamin=?, agama=?, sekolah_asal=? WHERE id=?';
        $nilai[] = $id;
    }
    mysqli_execute_query($db, $sql, $nilai);
}

// Menyamakan ejaan data lama agar tetap terpilih di formulir edit.
function normalisasi_agama(string $agama): string
{
    $lama = ['budha' => 'Buddha', 'katholik' => 'Katolik'];
    return $lama[strtolower($agama)] ?? ucfirst(strtolower($agama));
}

function form_siswa(array $d, array $err, string $tombol): void
{
    $salah = fn ($k) => isset($err[$k]) ? '<span class="error">' . e($err[$k]) . '</span>' : '';
    ?>
    <form method="post" class="form">
        <?= csrf_field() ?>
        <label for="nama">Nama lengkap</label>
        <input type="text" id="nama" name="nama" maxlength="64" required value="<?= e($d['nama'] ?? '') ?>">
        <?= $salah('nama') ?>

        <label for="alamat">Alamat tinggal</label>
        <textarea id="alamat" name="alamat" maxlength="255" rows="3" required><?= e($d['alamat'] ?? '') ?></textarea>
        <?= $salah('alamat') ?>

        <label for="sekolah_asal">Asal sekolah</label>
        <input type="text" id="sekolah_asal" name="sekolah_asal" maxlength="64" required value="<?= e($d['sekolah_asal'] ?? '') ?>">
        <?= $salah('sekolah_asal') ?>

        <label for="agama">Agama</label>
        <select id="agama" name="agama" required>
            <option value="">Pilih agama</option>
            <?php foreach (DAFTAR_AGAMA as $agama): ?>
                <option<?= ($d['agama'] ?? '') === $agama ? ' selected' : '' ?>><?= e($agama) ?></option>
            <?php endforeach; ?>
        </select>
        <?= $salah('agama') ?>

        <fieldset>
            <legend>Jenis kelamin</legend>
            <?php foreach (DAFTAR_JENIS_KELAMIN as $nilai => $label): ?>
                <label class="pilihan"><input type="radio" name="jenis_kelamin" value="<?= e($nilai) ?>" required<?= ($d['jenis_kelamin'] ?? '') === $nilai ? ' checked' : '' ?>> <?= e($label) ?></label>
            <?php endforeach; ?>
        </fieldset>
        <?= $salah('jenis_kelamin') ?>

        <button type="submit" class="btn"><?= e($tombol) ?></button>
    </form>
    <?php
}
