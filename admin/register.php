<?php
require_once __DIR__ . '/../includes/layout.php';

// Terbuka hanya untuk akun pertama (superadmin). Setelah itu hanya superadmin.
$pertama = !baris('SELECT 1 FROM users LIMIT 1');
if (!$pertama) {
    wajib_superadmin();
}

$username = '';
$err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$pertama && input('aksi') !== '') {
    proses(fn () => ubah_akun((int) input('id'), input('aksi'), input('nilai'), (int) input('jurusan_id')), 'register.php');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $username = input('username');
    $password = input('password');
    $peran = $pertama ? 'superadmin' : (isset(PERAN[input('peran')]) ? input('peran') : 'admin');

    if (!preg_match('/^[A-Za-z0-9_.]{3,50}$/', $username)) {
        $err['username'] = 'Username 3 sampai 50 karakter: huruf, angka, titik, atau garis bawah.';
    } elseif (baris('SELECT 1 FROM users WHERE username = ?', [$username])) {
        $err['username'] = 'Username sudah dipakai.';
    }
    if (strlen($password) < 8) {
        $err['password'] = 'Password minimal 8 karakter.';
    } elseif ($password !== input('confirm_password')) {
        $err['confirm_password'] = 'Konfirmasi password tidak sama.';
    }

    $jurusanId = null;
    try {
        $jurusanId = jurusan_akun($peran, (int) input('jurusan_id'));
    } catch (AturanDilanggar $e) {
        $err['jurusan_id'] = $e->getMessage();
    }

    if (!$err) {
        jalankan('INSERT INTO users (username, password, peran, jurusan_id) VALUES (?, ?, ?, ?)', [$username, password_hash($password, PASSWORD_DEFAULT), $peran, $jurusanId]);
        catat('akun baru', $username . ' ' . $peran);
        flash('Akun ' . $username . ' berhasil dibuat.');
        redirect($pertama ? 'login.php' : 'register.php');
    }
}

$salah = fn ($k) => isset($err[$k]) ? '<span class="error">' . e($err[$k]) . '</span>' : '';
$jurusan = daftar_jurusan(false);
$namaJurusan = array_column($jurusan, 'nama', 'id');
$pilihJurusan = function (int $terpilih, string $atribut) use ($jurusan) {
    echo '<select name="jurusan_id" ' . $atribut . '><option value="">Jurusan (khusus guru)</option>';
    foreach ($jurusan as $j) {
        echo '<option value="' . (int) $j['id'] . '"' . ((int) $j['id'] === $terpilih ? ' selected' : '') . '>' . e($j['nama']) . '</option>';
    }
    echo '</select>';
};
halaman_awal($pertama ? 'Buat superadmin' : 'Akun', '../');
?>
<h1><?= $pertama ? 'Buat akun superadmin' : 'Akun panitia, guru, dan superadmin' ?></h1>
<?php if (!$pertama): ?>
    <p>Panitia memeriksa berkas. Guru jurusan memanggil tes dan mengusulkan hasil. Superadmin menyetujui, mengumumkan, dan mengelola akun serta data.</p>
    <div class="row g-3 mb-4">
    <?php foreach (semua('SELECT id, username, peran, jurusan_id, aktif FROM users ORDER BY username') as $u): $id = (int) $u['id']; $sendiri = $id === $_SESSION['id']; ?>
        <div class="col-md-6 col-xl-4"><section class="kartu h-100 mb-0">
            <h2><?= e($u['username']) ?></h2>
            <p><span class="lencana"><?= e((PERAN[$u['peran']] ?? $u['peran']) . ($u['peran'] === 'guru' ? ' ' . ($namaJurusan[$u['jurusan_id']] ?? '') : '')) ?></span> <span class="lencana <?= $u['aktif'] ? 's-diterima' : 's-ditolak' ?>"><?= $u['aktif'] ? 'Aktif' : 'Nonaktif' ?></span></p>
            <?php if ($sendiri): ?><p class="mb-0 redup">Akun Anda.</p><?php else:
                $awal = '<form method="post" class="baris-akun"%s>' . csrf_field() . '<input type="hidden" name="id" value="' . $id . '"><input type="hidden" name="aksi" value="%s">'; ?>
                <?= sprintf($awal, '', 'peran') ?>
                    <select name="nilai" aria-label="Peran <?= e($u['username']) ?>"><?php foreach (PERAN as $k => $v): ?><option value="<?= $k ?>"<?= $k === $u['peran'] ? ' selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select>
                    <?php $pilihJurusan((int) $u['jurusan_id'], 'aria-label="Jurusan ' . e($u['username']) . '"'); ?>
                    <button type="submit" class="btn btn-garis">Simpan peran</button></form>
                <?= sprintf($awal, '', 'sandi') ?>
                    <input type="password" name="nilai" minlength="8" required autocomplete="new-password" placeholder="Password baru" aria-label="Password baru <?= e($u['username']) ?>">
                    <button type="submit" class="btn btn-garis">Atur ulang</button></form>
                <div class="aksi">
                    <?= sprintf($awal, '', 'aktif') ?><button type="submit" class="btn btn-garis"><?= $u['aktif'] ? 'Nonaktifkan' : 'Aktifkan' ?></button></form>
                    <?= sprintf($awal, ' data-konfirmasi="Hapus akun ini?"', 'hapus') ?><button type="submit" class="btn btn-bahaya">Hapus</button></form>
                </div>
            <?php endif; ?>
        </section></div>
    <?php endforeach; ?>
    </div>
<?php endif; ?>
<form method="post" class="form kartu<?= $pertama ? ' kartu-masuk' : '' ?>">
    <?php if (!$pertama): ?><h2>Akun baru</h2><?php endif; ?>
    <?= csrf_field() ?>
    <label for="username">Username</label>
    <input type="text" id="username" name="username" maxlength="50" required value="<?= e($username) ?>">
    <?= $salah('username') ?>
    <label for="password">Password</label>
    <input type="password" id="password" name="password" minlength="8" required autocomplete="new-password">
    <?= $salah('password') ?>
    <label for="confirm_password">Konfirmasi password</label>
    <input type="password" id="confirm_password" name="confirm_password" required autocomplete="new-password">
    <?= $salah('confirm_password') ?>
    <?php if (!$pertama): ?>
        <label for="peran">Peran</label>
        <select id="peran" name="peran"><?php foreach (PERAN as $k => $v): ?><option value="<?= $k ?>"><?= $v ?></option><?php endforeach; ?></select>
        <label for="jurusan_id">Jurusan</label>
        <?php $pilihJurusan((int) input('jurusan_id'), 'id="jurusan_id"'); ?>
        <?= $salah('jurusan_id') ?>
    <?php endif; ?>
    <button type="submit" class="btn btn-utama">Simpan</button>
</form>
<?php halaman_akhir(); ?>
