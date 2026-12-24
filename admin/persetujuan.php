<?php
require_once __DIR__ . '/../includes/layout.php';
wajib_superadmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    proses(function () {
        $aksi = input('aksi');
        if ($aksi === 'jadwal' || $aksi === 'umumkan') {
            $jadwal = $aksi === 'jadwal' ? input('jadwal') : null;
            $n = umumkan($jadwal);
            catat($jadwal ? 'jadwalkan pengumuman' : 'buka pengumuman', ($jadwal ? $jadwal . ', ' : '') . $n . ' usulan disetujui');
            return $n . ' usulan disetujui. ' . ($jadwal ? 'Hasil terbuka otomatis pada ' . waktu(str_replace('T', ' ', $jadwal)) . '.' : 'Semua siswa sekarang dapat melihat hasilnya.');
        }
        if ($aksi === 'kunci') {
            kunci_pengumuman();
            catat('kunci pengumuman');
            return 'Pengumuman dikunci. Hasil tersembunyi dari siswa.';
        }
        $id = (int) input('id_siswa');
        if ($aksi === 'kembalikan') {
            kembalikan_usulan($id);
        } elseif ($aksi === 'batalkan') {
            batalkan_keputusan($id);
        } else {
            throw new AturanDilanggar('Permintaan tidak dikenal.');
        }
        catat($aksi === 'batalkan' ? 'batalkan keputusan' : 'kembalikan usulan', siswa($id)['nomor'] ?? '');
        return $aksi === 'batalkan' ? 'Keputusan dibatalkan.' : 'Usulan dikembalikan ke guru.';
    }, 'persetujuan.php');
}

$p = pengaturan();
$umum = (bool) $p['diumumkan'];
$terjadwal = !$umum && $p['jadwal_umum'];
$pilih = 'SELECT s.*, j.nama AS jurusan FROM calon_siswa s LEFT JOIN jurusan j ON j.id = s.jurusan_id WHERE ';
$usulan = semua($pilih . "s.status = 'terverifikasi' AND s.usulan <> '' ORDER BY j.nama, s.usulan, s.nama");
$putus = semua($pilih . "s.status IN ('diterima', 'cadangan', 'ditolak') ORDER BY j.nama, s.status, s.nama");
$hitung = baris("SELECT COALESCE(SUM(status = 'terverifikasi' AND usulan = ''), 0) AS guru, COALESCE(SUM(status IN ('baru', 'perbaikan')), 0) AS berkas FROM calon_siswa");
$sisa = $hitung['berkas'] ? ' Masih ada ' . (int) $hitung['berkas'] . ' pendaftar yang berkasnya belum selesai diperiksa. Mereka belum mendapat hasil.' : '';

halaman_awal('Persetujuan', '../');
?>
<h1>Persetujuan dan pengumuman</h1>
<section class="kartu">
    <h2>Pengumuman <?= $umum ? 'terbuka' : ($terjadwal ? 'terjadwal' : 'terkunci') ?></h2>
    <p><?php if ($umum): ?>Siswa dapat melihat hasilnya di Cek status.<?php elseif ($terjadwal): ?>Semua hasil terbuka otomatis pada <strong><?= e(waktu($p['jadwal_umum'])) ?></strong> WIB.<?php else: ?>Siswa belum dapat melihat hasil apa pun.<?php endif; ?>
        Usulan guru: <?= count($usulan) ?>. Belum dinilai: <?= (int) $hitung['guru'] ?>. Sudah diputuskan: <?= count($putus) ?>.</p>
    <?php if (!$umum): ?>
        <?php if ($terjadwal && ($usulan || $hitung['guru'])): ?><div class="notice peringatan">Ada siswa yang belum diputuskan setelah jadwal dibuat. Jadwalkan ulang agar mereka ikut terumumkan.</div><?php endif; ?>
        <form method="post" class="saring" data-konfirmasi="<?= e('Setujui semua usulan dan jadwalkan pengumuman?' . $sisa) ?>">
            <?= csrf_field() ?><input type="hidden" name="aksi" value="jadwal">
            <label>Tanggal dan jam pengumuman <input type="datetime-local" name="jadwal" required value="<?= $terjadwal ? e(date('Y-m-d\TH:i', strtotime($p['jadwal_umum']))) : '' ?>"></label>
            <button type="submit" class="btn btn-aksen">Setujui semua dan jadwalkan</button>
        </form>
    <?php endif; ?>
    <div class="aksi">
        <?php if (!$umum): ?><form method="post" data-konfirmasi="<?= e('Setujui semua usulan dan umumkan sekarang?' . $sisa) ?>"><?= csrf_field() ?><input type="hidden" name="aksi" value="umumkan"><button type="submit" class="btn btn-garis">Setujui semua dan umumkan sekarang</button></form><?php endif; ?>
        <?php if ($umum || $terjadwal): ?><form method="post" data-konfirmasi="<?= $umum ? 'Kunci kembali? Hasil akan disembunyikan dari siswa.' : 'Batalkan jadwal pengumuman?' ?>"><?= csrf_field() ?><input type="hidden" name="aksi" value="kunci"><button type="submit" class="btn btn-bahaya"><?= $umum ? 'Kunci pengumuman' : 'Batalkan jadwal' ?></button></form><?php endif; ?>
    </div>
</section>

<h2>Usulan dari guru</h2>
<?php if (!$usulan): ?>
    <p class="kartu">Tidak ada usulan yang menunggu. Usulan muncul setelah guru menilai tes.</p>
<?php else: ?>
    <p>Periksa daftarnya. Semua disetujui sekaligus lewat tombol di atas. Kembalikan hanya usulan yang perlu dinilai ulang.</p>
    <div class="tabel tumpuk"><table role="table">
        <thead role="rowgroup"><tr role="row"><?php foreach (['Nama', 'Usulan', 'Jurusan', 'Nilai rapor', 'Nilai tes', 'Guru dan catatan', 'Tindakan'] as $k): ?><th role="columnheader"><?= $k ?></th><?php endforeach; ?></tr></thead>
        <tbody role="rowgroup">
        <?php foreach ($usulan as $s): ?>
            <tr role="row">
                <td role="cell" class="utama"><a href="detail.php?id=<?= (int) $s['id'] ?>"><?= e($s['nama']) ?></a></td>
                <td role="cell" data-label="Usulan"><?= lencana($s['usulan']) ?></td>
                <td role="cell" data-label="Jurusan"><?= e($s['jurusan']) ?></td>
                <td role="cell" data-label="Nilai rapor"><?= e(nilai_tampil($s['nilai'])) ?></td>
                <td role="cell" data-label="Nilai tes"><?= e(nilai_tampil($s['nilai_tes'])) ?></td>
                <td role="cell" data-label="Guru dan catatan"><span><?= e($s['usulan_oleh']) ?><?= $s['usulan_catatan'] !== '' ? '<br><small>' . e($s['usulan_catatan']) . '</small>' : '' ?></span></td>
                <td role="cell"><form method="post"><?= csrf_field() ?><input type="hidden" name="aksi" value="kembalikan"><input type="hidden" name="id_siswa" value="<?= (int) $s['id'] ?>"><button type="submit" class="btn btn-garis">Kembalikan</button></form></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
<?php endif; ?>

<h2>Sudah diputuskan</h2>
<div class="tabel tumpuk"><table role="table">
    <thead role="rowgroup"><tr role="row"><?php foreach (['Nama', 'Hasil', 'Jurusan', 'Tindakan'] as $k): ?><th role="columnheader"><?= $k ?></th><?php endforeach; ?></tr></thead>
    <tbody role="rowgroup">
    <?php foreach ($putus as $s): ?>
        <tr role="row">
            <td role="cell" class="utama"><a href="detail.php?id=<?= (int) $s['id'] ?>"><?= e($s['nama']) ?></a></td>
            <td role="cell" data-label="Hasil"><?= lencana($s['status']) ?></td>
            <td role="cell" data-label="Jurusan"><?= e($s['jurusan']) ?></td>
            <td role="cell"><?php if (!$umum): ?><form method="post" data-konfirmasi="Batalkan keputusan untuk siswa ini?"><?= csrf_field() ?><input type="hidden" name="aksi" value="batalkan"><input type="hidden" name="id_siswa" value="<?= (int) $s['id'] ?>"><button type="submit" class="btn btn-garis">Batalkan</button></form><?php else: ?>Terkunci<?php endif; ?></td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$putus): ?><tr role="row"><td role="cell" colspan="4">Belum ada keputusan.</td></tr><?php endif; ?>
    </tbody>
</table></div>
<?php halaman_akhir(); ?>
