<?php
require_once __DIR__ . '/../includes/layout.php';

// Terbuka hanya untuk admin pertama. Setelah itu wajib login.
if (mysqli_fetch_row(mysqli_query($db, 'SELECT 1 FROM users LIMIT 1'))) {
    wajib_login();
}

$username = '';
$err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $username = input('username');
    $password = input('password');

    if (!preg_match('/^[A-Za-z0-9_.]{3,50}$/', $username)) {
        $err['username'] = 'Username 3 sampai 50 karakter: huruf, angka, titik, atau garis bawah.';
    } elseif (mysqli_fetch_row(mysqli_execute_query($db, 'SELECT 1 FROM users WHERE username = ?', [$username]))) {
        $err['username'] = 'Username sudah dipakai.';
    }
    if (strlen($password) < 8) {
        $err['password'] = 'Password minimal 8 karakter.';
    } elseif ($password !== input('confirm_password')) {
        $err['confirm_password'] = 'Konfirmasi password tidak sama.';
    }

    if (!$err) {
        mysqli_execute_query($db, 'INSERT INTO users (username, password) VALUES (?, ?)', [$username, password_hash($password, PASSWORD_DEFAULT)]);
        flash('Akun admin berhasil dibuat.');
        redirect(sudah_login() ? 'index.php' : 'login.php');
    }
}

$salah = fn ($k) => isset($err[$k]) ? '<span class="error">' . e($err[$k]) . '</span>' : '';
halaman_awal('Buat Akun Admin', '../');
?>
<h1>Buat Akun Admin</h1>
<form method="post" class="form">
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
    <button type="submit" class="btn">Simpan</button>
</form>
<?php halaman_akhir(); ?>
