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
    $user = $blokir ? null : baris('SELECT id, username, password FROM users WHERE username = ?', [$username]);

    if ($user && password_verify($password, $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['loggedin'] = true;
        $_SESSION['id'] = (int) $user['id'];
        $_SESSION['username'] = $user['username'];
        redirect('index.php');
    }
    if (!$blokir) {
        catat_gagal($username);
    }
    // Pesan sengaja sama agar username terdaftar tidak bisa ditebak.
    $err = $blokir ? 'Terlalu banyak percobaan. Coba lagi 15 menit lagi.' : 'Username atau password salah.';
}

$belumAdaAdmin = !mysqli_fetch_row(mysqli_query($db, 'SELECT 1 FROM users LIMIT 1'));

halaman_awal('Login Admin', '../');
?>
<h1>Login Admin</h1>
<form method="post" class="form">
    <?= csrf_field() ?>
    <?php if ($err): ?><p class="error" role="alert"><?= e($err) ?></p><?php endif; ?>
    <label for="username">Username</label>
    <input type="text" id="username" name="username" required autocomplete="username" value="<?= e($username) ?>">
    <label for="password">Password</label>
    <input type="password" id="password" name="password" required autocomplete="current-password">
    <button type="submit" class="btn">Masuk</button>
    <?php if ($belumAdaAdmin): ?><p>Belum ada akun admin. <a href="register.php">Buat admin pertama</a>.</p><?php endif; ?>
</form>
<?php halaman_akhir(); ?>
