<?php
require_once __DIR__ . '/../includes/layout.php';
wajib_superadmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    catat('unduh cadangan');
    header('Content-Type: application/sql; charset=utf-8');
    header('Content-Disposition: attachment; filename="cadangan-psb-' . date('Y-m-d-His') . '.sql"');
    header('Cache-Control: private, no-store');
    cadangan_sql(function (string $s) { echo $s; });
    exit;
}

halaman_awal('Cadangan Data', '../');
?>
<div class="lebar-sedang">
    <h1>Cadangan data</h1>
    <form method="post" class="kartu">
        <?= csrf_field() ?>
        <p>Unduhan berisi data pendaftar dan akun. Simpan di tempat yang aman.</p>
        <p>Berkas unggahan tidak ikut. Salin folder <code>uploads</code> secara terpisah.</p>
        <button type="submit" class="btn">Unduh cadangan database</button>
    </form>
</div>
<?php halaman_akhir(); ?>
