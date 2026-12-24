<?php
require_once __DIR__ . '/../includes/layout.php';
wajib_login(true);

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $user = mysqli_fetch_assoc(mysqli_execute_query($db, 'SELECT password FROM users WHERE id = ?', [$_SESSION['id']]));
    $baru = input('new_password');

    if (!$user || !password_verify(input('old_password'), $user['password'])) {
        $err = 'Password lama salah.';
    } elseif (strlen($baru) < 8) {
        $err = 'Password baru minimal 8 karakter.';
    } elseif ($baru !== input('confirm_password')) {
        $err = 'Konfirmasi password tidak sama.';
    } else {
        mysqli_execute_query($db, 'UPDATE users SET password = ? WHERE id = ?', [password_hash($baru, PASSWORD_DEFAULT), $_SESSION['id']]);
        session_regenerate_id(true);
        flash('Password berhasil diganti.');
        redirect('ganti-password.php');
    }
}

halaman_awal('Ganti password', '../');
?>
<h1>Ganti password</h1>
<form method="post" class="form kartu">
    <?= csrf_field() ?>
    <?php if ($err): ?><p class="error" role="alert"><?= e($err) ?></p><?php endif; ?>
    <label for="old_password">Password lama</label>
    <input type="password" id="old_password" name="old_password" required autocomplete="current-password">
    <label for="new_password">Password baru</label>
    <input type="password" id="new_password" name="new_password" minlength="8" required autocomplete="new-password">
    <label for="confirm_password">Konfirmasi password baru</label>
    <input type="password" id="confirm_password" name="confirm_password" required autocomplete="new-password">
    <button type="submit" class="btn btn-utama">Simpan</button>
</form>
<?php halaman_akhir(); ?>
