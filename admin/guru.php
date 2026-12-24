<?php
require_once __DIR__ . '/../includes/layout.php';
wajib_guru();
$jurusan = jurusan_guru();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    proses(function () use ($jurusan) {
        $id = array_map('intval', (array) ($_POST['id'] ?? []));
        $n = panggil_tes($id, input('jadwal'), input('tempat'), $jurusan);
        catat('panggil tes', $n . ' siswa, ' . input('jadwal'));
        return $n . ' siswa dipanggil tes. Jadwal tampil di halaman Cek status mereka.';
    }, 'guru.php');
}

$siswa = semua("SELECT s.*, j.nama AS jurusan FROM calon_siswa s JOIN jurusan j ON j.id = s.jurusan_id
    WHERE s.status NOT IN ('baru', 'perbaikan') AND (? IS NULL OR s.jurusan_id = ?) ORDER BY s.usulan <> '', s.status <> 'terverifikasi', s.nama", [$jurusan, $jurusan]);
$antre = array_filter($siswa, fn ($s) => $s['status'] === 'terverifikasi');
$namaJurusan = $jurusan === null ? 'semua jurusan' : (baris('SELECT nama FROM jurusan WHERE id = ?', [$jurusan])['nama'] ?? '-');

halaman_awal('Siswa jurusan', '../');
?>
<h1>Tes <?= e($namaJurusan) ?></h1>
<p>Centang siswa, isi jadwal, lalu panggil. Setelah tes, buka nama siswa untuk mengusulkan hasil.</p>
<form method="post">
    <?= csrf_field() ?>
    <?php if ($antre): ?><div class="saring kartu">
        <label>Waktu tes <input type="datetime-local" name="jadwal" required></label>
        <label>Tempat tes <input type="text" name="tempat" maxlength="100" required></label>
        <button type="submit" class="btn">Panggil tes</button>
    </div>
    <label class="centang-semua" hidden><input type="checkbox" data-semua> Pilih semua</label><?php endif; ?>
    <div class="tabel tumpuk"><table role="table">
        <thead role="rowgroup"><tr role="row"><?php foreach (['Pilih', 'Nama', 'Tahap', 'Nomor HP', 'Nilai rapor', 'Jadwal tes'] as $k): ?><th role="columnheader"><?= $k ?></th><?php endforeach; ?></tr></thead>
        <tbody role="rowgroup">
        <?php foreach ($siswa as $s): $terbuka = $s['status'] === 'terverifikasi'; ?>
            <tr role="row">
                <td role="cell"><?php if ($terbuka): ?><label class="centang"><input type="checkbox" name="id[]" value="<?= (int) $s['id'] ?>" aria-label="Pilih <?= e($s['nama']) ?>"></label><?php endif; ?></td>
                <td role="cell" class="utama"><?php if ($terbuka): ?><a href="nilai.php?id=<?= (int) $s['id'] ?>"><?= e($s['nama']) ?></a><?php else: ?><?= e($s['nama']) ?><?php endif; ?><?= $jurusan === null ? '<br><small>' . e($s['jurusan']) . '</small>' : '' ?></td>
                <td role="cell" data-label="Tahap"><span><?php
                    if (!$terbuka) echo lencana($s['status']);
                    elseif ($s['usulan']) echo '<span class="lencana">Diusulkan: ' . e(STATUS[$s['usulan']]) . '</span>';
                    elseif ($s['tes_jadwal']) echo '<span class="lencana s-perbaikan">Menunggu hasil tes</span>';
                    else echo '<span class="lencana s-baru">Belum dipanggil</span>'; ?></span></td>
                <td role="cell" data-label="Nomor HP"><a href="tel:<?= e($s['telepon']) ?>"><?= e($s['telepon']) ?></a></td>
                <td role="cell" data-label="Nilai rapor"><?= e(nilai_tampil($s['nilai'])) ?></td>
                <td role="cell" data-label="Jadwal tes"><?= $s['tes_jadwal'] ? e(waktu($s['tes_jadwal'])) : '-' ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$siswa): ?><tr role="row"><td role="cell" colspan="6">Belum ada siswa dengan berkas lengkap di jurusan ini.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
</form>
<?php halaman_akhir(); ?>
