<?php
require_once __DIR__ . '/../includes/layout.php';
wajib_superadmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    proses(function () {
        $aksi = input('aksi');
        if ($aksi === 'umumkan' || $aksi === 'kunci') {
            atur_pengumuman($aksi === 'umumkan');
            catat($aksi === 'umumkan' ? 'buka pengumuman' : 'kunci pengumuman');
            return $aksi === 'umumkan' ? 'Pengumuman dibuka. Semua siswa sekarang dapat melihat hasilnya.' : 'Pengumuman dikunci. Hasil tersembunyi dari siswa.';
        }
        if ($aksi === 'setujui') {
            $n = setujui_usulan((array) ($_POST['id'] ?? []));
            catat('setujui usulan', $n . ' siswa');
            return $n . ' usulan disetujui.';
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

$umum = (bool) pengaturan()['diumumkan'];
$pilih = 'SELECT s.*, j.nama AS jurusan FROM calon_siswa s LEFT JOIN jurusan j ON j.id = s.jurusan_id WHERE ';
$usulan = semua($pilih . "s.status = 'terverifikasi' AND s.usulan <> '' ORDER BY j.nama, s.usulan, s.nama");
$putus = semua($pilih . "s.status IN ('diterima', 'cadangan', 'ditolak') ORDER BY j.nama, s.status, s.nama");
$hitung = baris("SELECT COALESCE(SUM(status = 'terverifikasi' AND usulan = ''), 0) AS guru, COALESCE(SUM(status IN ('baru', 'perbaikan')), 0) AS berkas FROM calon_siswa");
$konfirmasi = 'Umumkan hasil ke semua siswa sekarang?' . ($hitung['berkas'] ? ' Masih ada ' . (int) $hitung['berkas'] . ' pendaftar yang berkasnya belum selesai diperiksa. Mereka belum mendapat hasil.' : '');

halaman_awal('Persetujuan', '../');
?>
<h1>Persetujuan dan pengumuman</h1>
<section class="kartu saklar">
    <div>
        <h2>Pengumuman <?= $umum ? 'terbuka' : 'terkunci' ?></h2>
        <p class="mb-0"><?= $umum ? 'Siswa dapat melihat hasilnya di Cek status.' : 'Siswa belum dapat melihat hasil apa pun.' ?>
            Menunggu persetujuan: <?= count($usulan) ?>. Menunggu guru: <?= (int) $hitung['guru'] ?>. Sudah diputuskan: <?= count($putus) ?>.</p>
    </div>
    <form method="post" data-konfirmasi="<?= e($umum ? 'Kunci kembali? Hasil akan disembunyikan dari siswa.' : $konfirmasi) ?>">
        <?= csrf_field() ?><input type="hidden" name="aksi" value="<?= $umum ? 'kunci' : 'umumkan' ?>">
        <button type="submit" class="btn <?= $umum ? 'btn-bahaya' : 'btn-aksen' ?>"><?= $umum ? 'Kunci pengumuman' : 'Buka kunci pengumuman' ?></button>
    </form>
</section>

<h2>Usulan dari guru</h2>
<?php if (!$usulan): ?>
    <p class="kartu">Tidak ada usulan yang menunggu. Usulan muncul setelah guru menilai tes.</p>
<?php else: ?>
    <form method="post" id="setujui"><?= csrf_field() ?><input type="hidden" name="aksi" value="setujui">
        <label class="centang-semua" hidden><input type="checkbox" data-semua> Pilih semua</label>
    </form>
    <div class="tabel tumpuk"><table role="table">
        <thead role="rowgroup"><tr role="row"><?php foreach (['Pilih', 'Nama', 'Usulan', 'Jurusan', 'Nilai rapor', 'Nilai tes', 'Guru dan catatan', 'Tindakan'] as $k): ?><th role="columnheader"><?= $k ?></th><?php endforeach; ?></tr></thead>
        <tbody role="rowgroup">
        <?php foreach ($usulan as $s): ?>
            <tr role="row">
                <td role="cell"><label class="centang"><input type="checkbox" form="setujui" name="id[]" value="<?= (int) $s['id'] ?>" aria-label="Pilih <?= e($s['nama']) ?>"></label></td>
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
    <p class="aksi"><button type="submit" form="setujui" class="btn">Setujui yang dicentang</button></p>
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
