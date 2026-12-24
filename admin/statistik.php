<?php
require_once __DIR__ . '/../includes/layout.php';
wajib_superadmin();

// Grafik batang sederhana. Nilai selalu ditulis, tidak hanya digambar.
function grafik(string $judul, array $data): void
{
    echo '<section class="kartu"><h2>' . e($judul) . '</h2>';
    if (!$data) {
        echo '<p class="redup">Belum ada data.</p></section>';
        return;
    }
    $maks = max(1, ...array_values($data));
    echo '<ul class="grafik">';
    foreach ($data as $label => $n) {
        echo '<li><span>' . e($label) . '</span><span class="batang" aria-hidden="true"><i style="width:' . round($n / $maks * 100) . '%"></i></span><strong>' . (int) $n . '</strong></li>';
    }
    echo '</ul></section>';
}
$hitung = fn (string $sql) => array_column(semua($sql), 'n', 'k');

$perHari = $hitung('SELECT DATE(dibuat) AS k, COUNT(*) AS n FROM calon_siswa WHERE dibuat >= CURDATE() - INTERVAL 13 DAY GROUP BY k');
$hari = [];
for ($i = 13; $i >= 0; $i--) {
    $t = date('Y-m-d', strtotime("-$i day"));
    $hari[tanggal($t)] = (int) ($perHari[$t] ?? 0);
}
$gender = [];
foreach ($hitung('SELECT jenis_kelamin AS k, COUNT(*) AS n FROM calon_siswa GROUP BY k') as $k => $n) {
    $gender[DAFTAR_JENIS_KELAMIN[$k] ?? $k] = $n;
}

halaman_awal('Statistik', '../');
?>
<h1>Statistik pendaftaran</h1>
<div class="row g-3">
    <div class="col-xl-6"><?php grafik('Pendaftar 14 hari terakhir', $hari); ?></div>
    <div class="col-xl-6">
        <?php grafik('Peminat per jurusan', $hitung('SELECT j.nama AS k, COUNT(s.id) AS n FROM jurusan j LEFT JOIN calon_siswa s ON s.jurusan_id = j.id GROUP BY j.id ORDER BY n DESC')); ?>
        <?php grafik('Jenis kelamin', $gender); ?>
        <?php grafik('10 asal sekolah terbanyak', $hitung('SELECT sekolah_asal AS k, COUNT(*) AS n FROM calon_siswa GROUP BY sekolah_asal ORDER BY n DESC, k LIMIT 10')); ?>
    </div>
</div>
<?php halaman_akhir(); ?>
