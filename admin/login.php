<?php
require_once __DIR__ . '/../includes/layout.php';

if (sudah_login()) {
    redirect('index.php');
}

$username = '';
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $username = input('username');
    $password = input('password');
    $blokir = diblokir($username);
    $user = $blokir ? null : baris('SELECT id, username, password, peran FROM users WHERE username = ? AND aktif = 1', [$username]);

    if ($user && password_verify($password, $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['loggedin'] = true;
        $_SESSION['id'] = (int) $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['peran'] = $user['peran'];
        catat('masuk');
        redirect($user['peran'] === 'guru' ? 'guru.php' : 'index.php');
    }
    if (!$blokir) {
        catat_gagal($username);
    }
    // Pesan sengaja sama agar username terdaftar tidak bisa ditebak.
    $err = $blokir ? 'Terlalu banyak percobaan. Coba lagi 15 menit lagi.' : 'Username atau password salah.';
}

$belumAdaAdmin = !mysqli_fetch_row(mysqli_query($db, 'SELECT 1 FROM users LIMIT 1'));

halaman_awal('Masuk panitia', '../');
?>
<form method="post" class="form kartu kartu-masuk">
    <h1>Masuk panitia</h1>
    <?= csrf_field() ?>
    <?php if ($err): ?><p class="error" role="alert"><?= e($err) ?></p><?php endif; ?>
    <label for="username">Username</label>
    <input type="text" id="username" name="username" required autocomplete="username" value="<?= e($username) ?>">
    <label for="password">Password</label>
    <input type="password" id="password" name="password" required autocomplete="current-password">
    <button type="submit" class="btn btn-utama">Masuk</button>
    <?php if ($belumAdaAdmin): ?><p>Belum ada akun admin. <a href="register.php">Buat akun superadmin</a>.</p><?php endif; ?>
</form>
<?php halaman_akhir(); ?>
