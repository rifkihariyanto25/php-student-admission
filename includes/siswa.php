<?php
require_once __DIR__ . '/functions.php';

const KOLOM_SISWA = ['nisn', 'nama', 'tempat_lahir', 'tanggal_lahir', 'jenis_kelamin', 'agama', 'alamat', 'telepon', 'nama_wali', 'sekolah_asal', 'nilai', 'jurusan_id'];
// Kolom yang boleh kosong saat admin melengkapi data lama.
const KOLOM_TAMBAHAN = ['nisn', 'tempat_lahir', 'tanggal_lahir', 'telepon', 'nama_wali', 'nilai', 'jurusan_id'];
const STATUS = [
    'baru' => 'Menunggu pemeriksaan',
    'perbaikan' => 'Perlu diperbaiki',
    'terverifikasi' => 'Berkas lengkap',
    'diterima' => 'Diterima',
    'cadangan' => 'Cadangan',
    'ditolak' => 'Tidak diterima',
];
const STATUS_HASIL = ['diterima', 'cadangan', 'ditolak'];
const JENIS_BERKAS = ['ijazah' => 'Ijazah atau surat keterangan lulus', 'kk' => 'Kartu keluarga', 'akta' => 'Akta kelahiran', 'foto' => 'Pas foto'];
const TIPE_BERKAS = ['image/jpeg' => 'JPG', 'image/png' => 'PNG', 'application/pdf' => 'PDF'];
const MAKS_BERKAS = 2 * 1024 * 1024;

function folder_berkas(): string
{
    return getenv('UPLOAD_DIR') ?: __DIR__ . '/../uploads';
}

function pengaturan(): array
{
    return baris('SELECT * FROM pengaturan WHERE id = 1') ?: ['ditutup' => 0, 'buka' => null, 'tutup' => null, 'diumumkan' => 0, 'daftar_publik' => 1, 'info_daftar_ulang' => ''];
}

function pendaftaran_dibuka(): bool
{
    $p = pengaturan();
    $hari = date('Y-m-d');
    return !$p['ditutup'] && (!$p['buka'] || $hari >= $p['buka']) && (!$p['tutup'] || $hari <= $p['tutup']);
}

// Tombol panitia. Membuka juga menghapus jadwal yang masih membuat pendaftaran tertutup.
function atur_pendaftaran(bool $buka): void
{
    if (!$buka) {
        jalankan('UPDATE pengaturan SET ditutup = 1 WHERE id = 1');
        return;
    }
    $hari = date('Y-m-d');
    jalankan('UPDATE pengaturan SET ditutup = 0, buka = IF(buka > ?, NULL, buka), tutup = IF(tutup < ?, NULL, tutup) WHERE id = 1', [$hari, $hari]);
}

// 81.00 ditampilkan 81, 82.50 ditampilkan 82,5.
function nilai_tampil($n): string
{
    return $n === null || $n === '' ? '-' : rtrim(rtrim(number_format((float) $n, 2, ',', ''), '0'), ',');
}

function waktu(string $t): string
{
    return tanggal($t) . ', ' . date('H.i', strtotime($t));
}

function tanggal(?string $t): string
{
    static $bulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    if (!$t) {
        return '-';
    }
    $w = strtotime($t);
    return date('j', $w) . ' ' . $bulan[(int) date('n', $w)] . ' ' . date('Y', $w);
}

function daftar_jurusan(bool $aktifSaja = true): array
{
    return semua('SELECT * FROM jurusan' . ($aktifSaja ? ' WHERE aktif = 1' : '') . ' ORDER BY nama');
}

function data_siswa_dari_post(): array
{
    $data = [];
    foreach (KOLOM_SISWA as $kolom) {
        $data[$kolom] = input($kolom);
    }
    $data['nilai'] = str_replace(',', '.', $data['nilai']);
    return $data;
}

// Mengembalikan daftar kesalahan per kolom. Kosong berarti data valid.
function validasi_siswa(array $d, bool $lengkap = true, ?int $id = null): array
{
    $err = [];
    if (!preg_match("/^[\p{L}][\p{L} .,'-]{0,63}$/u", $d['nama'])) {
        $err['nama'] = 'Isi nama lengkap (huruf, spasi, titik; maksimal 64 karakter).';
    }
    if ($d['alamat'] === '' || mb_strlen($d['alamat']) > 255) {
        $err['alamat'] = 'Isi alamat (maksimal 255 karakter).';
    }
    if (!isset(DAFTAR_JENIS_KELAMIN[$d['jenis_kelamin']])) {
        $err['jenis_kelamin'] = 'Pilih jenis kelamin.';
    }
    if (!in_array($d['agama'], DAFTAR_AGAMA, true)) {
        $err['agama'] = 'Pilih agama.';
    }
    if ($d['sekolah_asal'] === '' || mb_strlen($d['sekolah_asal']) > 64) {
        $err['sekolah_asal'] = 'Isi asal sekolah (maksimal 64 karakter).';
    }

    $perlu = fn (string $k) => $lengkap || $d[$k] !== '';
    if ($perlu('nisn')) {
        if (!preg_match('/^\d{10}$/', $d['nisn'])) {
            $err['nisn'] = 'NISN terdiri dari 10 angka.';
        } elseif (baris('SELECT 1 FROM calon_siswa WHERE nisn = ? AND id <> ?', [$d['nisn'], $id ?? 0])) {
            $err['nisn'] = 'NISN ini sudah terdaftar. Buka menu Cek status.';
        }
    }
    if ($perlu('tempat_lahir') && ($d['tempat_lahir'] === '' || mb_strlen($d['tempat_lahir']) > 64)) {
        $err['tempat_lahir'] = 'Isi tempat lahir.';
    }
    if ($perlu('tanggal_lahir')) {
        $t = DateTime::createFromFormat('!Y-m-d', $d['tanggal_lahir']);
        if (!$t || $t->format('Y-m-d') !== $d['tanggal_lahir'] || $t > new DateTime('-10 years') || $t < new DateTime('-30 years')) {
            $err['tanggal_lahir'] = 'Isi tanggal lahir yang benar.';
        }
    }
    if ($perlu('telepon') && !preg_match('/^(\+62|0)\d{8,13}$/', $d['telepon'])) {
        $err['telepon'] = 'Isi nomor telepon, contoh 081234567890.';
    }
    if ($perlu('nama_wali') && !preg_match("/^[\p{L}][\p{L} .,'-]{0,63}$/u", $d['nama_wali'])) {
        $err['nama_wali'] = 'Isi nama orang tua atau wali.';
    }
    if ($perlu('nilai') && (!is_numeric($d['nilai']) || $d['nilai'] < 0 || $d['nilai'] > 100)) {
        $err['nilai'] = 'Isi nilai rata-rata rapor, 0 sampai 100.';
    }
    if ($perlu('jurusan_id')) {
        // Jurusan nonaktif tetap sah bagi siswa yang sudah memilihnya.
        $sah = baris('SELECT 1 FROM jurusan j WHERE j.id = ? AND (j.aktif = 1 OR EXISTS (SELECT 1 FROM calon_siswa s WHERE s.id = ? AND s.jurusan_id = j.id))', [(int) $d['jurusan_id'], $id ?? 0]);
        if (!$sah) {
            $err['jurusan_id'] = 'Pilih jurusan.';
        }
    }
    return $err;
}

function simpan_siswa(array $d, ?int $id = null): int
{
    global $db;
    $nilai = [];
    foreach (KOLOM_SISWA as $k) {
        $nilai[] = in_array($k, ['nisn', 'tanggal_lahir', 'nilai', 'jurusan_id'], true) && $d[$k] === '' ? null : $d[$k];
    }
    try {
        if ($id === null) {
            jalankan('INSERT INTO calon_siswa (' . implode(', ', KOLOM_SISWA) . ') VALUES (' . implode(', ', array_fill(0, count(KOLOM_SISWA), '?')) . ')', $nilai);
            $id = (int) mysqli_insert_id($db);
            jalankan("UPDATE calon_siswa SET nomor = CONCAT('PSB-', YEAR(dibuat), '-', LPAD(id, 4, '0')) WHERE id = ?", [$id]);
        } else {
            jalankan('UPDATE calon_siswa SET ' . implode(' = ?, ', KOLOM_SISWA) . ' = ? WHERE id = ?', [...$nilai, $id]);
        }
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() === 1062) {
            throw new AturanDilanggar('NISN ini sudah terdaftar.');
        }
        throw $e;
    }
    return $id;
}

function siswa(int $id): ?array
{
    return baris('SELECT s.*, j.nama AS jurusan FROM calon_siswa s LEFT JOIN jurusan j ON j.id = s.jurusan_id WHERE s.id = ?', [$id]);
}

// Hasil seleksi disembunyikan sampai diumumkan.
function status_tampil(array $s): string
{
    return in_array($s['status'], STATUS_HASIL, true) && !pengaturan()['diumumkan'] ? 'terverifikasi' : $s['status'];
}

function boleh_diubah(array $s): bool
{
    return in_array($s['status'], ['baru', 'perbaikan'], true);
}

function cari_pendaftar(string $nomor, string $tanggalLahir): int
{
    $kunci = 'status';
    if (diblokir($kunci)) {
        throw new AturanDilanggar('Terlalu banyak percobaan. Coba lagi 15 menit lagi.');
    }
    $s = baris('SELECT id FROM calon_siswa WHERE nomor = ? AND tanggal_lahir = ?', [strtoupper($nomor), $tanggalLahir]);
    if (!$s) {
        catat_gagal($kunci);
        throw new AturanDilanggar('Nomor pendaftaran atau tanggal lahir tidak cocok.');
    }
    return (int) $s['id'];
}

function berkas_siswa(int $siswaId): array
{
    return array_column(semua('SELECT * FROM berkas WHERE siswa_id = ?', [$siswaId]), null, 'jenis');
}

// $file: satu elemen $_FILES. Isi berkas diperiksa, bukan hanya namanya.
function simpan_berkas(int $siswaId, string $jenis, array $file, ?callable $pindah = null): void
{
    if (!isset(JENIS_BERKAS[$jenis])) {
        throw new AturanDilanggar('Jenis berkas tidak dikenal.');
    }
    $galat = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($galat === UPLOAD_ERR_NO_FILE) {
        throw new AturanDilanggar('Pilih berkas terlebih dahulu.');
    }
    if ($galat !== UPLOAD_ERR_OK || filesize($file['tmp_name']) > MAKS_BERKAS) {
        throw new AturanDilanggar('Ukuran berkas maksimal 2 MB.');
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset(TIPE_BERKAS[$mime])) {
        throw new AturanDilanggar('Berkas harus berupa foto JPG, PNG, atau PDF.');
    }
    $nama = bin2hex(random_bytes(16));
    if (!($pindah ?? 'move_uploaded_file')($file['tmp_name'], folder_berkas() . '/' . $nama)) {
        throw new AturanDilanggar('Berkas gagal disimpan. Pastikan folder uploads dapat ditulisi.');
    }
    $lama = baris('SELECT file FROM berkas WHERE siswa_id = ? AND jenis = ?', [$siswaId, $jenis]);
    jalankan('REPLACE INTO berkas (siswa_id, jenis, file, mime) VALUES (?, ?, ?, ?)', [$siswaId, $jenis, $nama, $mime]);
    if ($lama) {
        @unlink(folder_berkas() . '/' . $lama['file']);
    }
}

function hapus_siswa(int $id): void
{
    foreach (berkas_siswa($id) as $b) {
        @unlink(folder_berkas() . '/' . $b['file']);
    }
    jalankan('DELETE FROM berkas WHERE siswa_id = ?', [$id]);
    jalankan('DELETE FROM calon_siswa WHERE id = ?', [$id]);
}

// Mencegah dua admin melampaui kuota pada saat bersamaan.
function dengan_kunci(callable $aksi): mixed
{
    if ((int) baris("SELECT GET_LOCK('psb_seleksi', 5) AS k")['k'] !== 1) {
        throw new AturanDilanggar('Sistem sedang sibuk. Coba lagi.');
    }
    try {
        return $aksi();
    } finally {
        baris("SELECT RELEASE_LOCK('psb_seleksi') AS k");
    }
}

function ubah_status(int $id, string $status, string $catatan): void
{
    if (!isset(STATUS[$status]) || mb_strlen($catatan) > 500) {
        throw new AturanDilanggar('Status atau catatan tidak sah (maksimal 500 karakter).');
    }
    if ($status === 'perbaikan' && $catatan === '') {
        throw new AturanDilanggar('Tulis apa yang harus diperbaiki.');
    }
    dengan_kunci(function () use ($id, $status, $catatan) {
        $s = siswa($id) ?? throw new AturanDilanggar('Data tidak ditemukan.');
        if ($s['daftar_ulang'] && $status !== 'diterima') {
            throw new AturanDilanggar('Batalkan tanda daftar ulang terlebih dahulu.');
        }
        if ($status === 'diterima' && $s['status'] !== 'diterima') {
            $j = baris('SELECT kuota FROM jurusan WHERE id = ?', [$s['jurusan_id']]) ?? throw new AturanDilanggar('Siswa ini belum memilih jurusan.');
            $isi = (int) baris("SELECT COUNT(*) AS n FROM calon_siswa WHERE jurusan_id = ? AND status = 'diterima'", [$s['jurusan_id']])['n'];
            if ($isi >= $j['kuota']) {
                throw new AturanDilanggar('Kuota jurusan sudah penuh.');
            }
        }
        jalankan('UPDATE calon_siswa SET status = ?, catatan = ? WHERE id = ?', [$status, $catatan, $id]);
    });
}

// Peringkat per jurusan menurut nilai, lalu waktu daftar. Di luar kuota menjadi cadangan.
function jalankan_seleksi(): int
{
    if (pengaturan()['diumumkan']) {
        throw new AturanDilanggar('Hasil sudah diumumkan. Tutup pengumuman dahulu untuk menyeleksi ulang.');
    }
    return dengan_kunci(function () {
        $diterima = 0;
        foreach (daftar_jurusan(false) as $j) {
            $calon = semua("SELECT id FROM calon_siswa WHERE jurusan_id = ? AND status IN ('terverifikasi', 'diterima', 'cadangan')
                ORDER BY daftar_ulang IS NULL, nilai DESC, dibuat, id", [$j['id']]);
            foreach ($calon as $i => $c) {
                $lolos = $i < $j['kuota'];
                jalankan('UPDATE calon_siswa SET status = ? WHERE id = ?', [$lolos ? 'diterima' : 'cadangan', $c['id']]);
                $diterima += (int) $lolos;
            }
        }
        return $diterima;
    });
}

function tandai_daftar_ulang(int $id, bool $sudah): void
{
    $n = $sudah
        ? jalankan("UPDATE calon_siswa SET daftar_ulang = NOW() WHERE id = ? AND status = 'diterima' AND daftar_ulang IS NULL", [$id])
        : jalankan('UPDATE calon_siswa SET daftar_ulang = NULL WHERE id = ?', [$id]);
    if (!$n) {
        throw new AturanDilanggar('Hanya siswa yang diterima yang dapat daftar ulang.');
    }
}

// Menyamakan ejaan data lama agar tetap terpilih di formulir edit.
function normalisasi_agama(string $agama): string
{
    $lama = ['budha' => 'Buddha', 'katholik' => 'Katolik'];
    return $lama[strtolower($agama)] ?? ucfirst(strtolower($agama));
}

// Nilai teks yang diawali tanda rumus diberi apostrof agar aman dibuka di Excel.
function sel_csv(?string $v): string
{
    $v = (string) $v;
    return preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v;
}

function form_siswa(array $d, array $err, string $tombol, bool $lengkap = true, bool $terkunci = false): void
{
    $isian = function (string $k, string $label, string $atribut, string $bantuan = '') use ($d, $err, $lengkap) {
        $wajib = $lengkap || !in_array($k, KOLOM_TAMBAHAN, true);
        echo '<label for="' . $k . '">' . e($label) . '</label>';
        if ($bantuan) {
            echo '<small id="' . $k . '-bantuan">' . e($bantuan) . '</small>';
        }
        echo '<input id="' . $k . '" name="' . $k . '" ' . $atribut . ($wajib ? ' required' : '')
            . ($bantuan ? ' aria-describedby="' . $k . '-bantuan"' : '') . ' value="' . e($d[$k] ?? '') . '">';
        if (isset($err[$k])) {
            echo '<span class="error">' . e($err[$k]) . '</span>';
        }
    };
    $salah = fn ($k) => isset($err[$k]) ? '<span class="error">' . e($err[$k]) . '</span>' : '';
    $jurusan = semua('SELECT id, nama FROM jurusan WHERE aktif = 1 OR id = ? ORDER BY nama', [(int) ($d['jurusan_id'] ?? 0)]);
    ?>
    <form method="post" class="form kartu"<?= $terkunci ? '' : ' data-bertahap' ?>>
        <?= csrf_field() ?>
        <?php if ($terkunci): ?><fieldset disabled class="kunci"><?php endif; ?>
        <?php if ($err): ?><p class="notice salah" role="alert">Ada isian yang perlu diperbaiki. Lihat tulisan merah.</p><?php endif; ?>
        <fieldset>
            <legend>Data diri</legend>
            <?php
            $isian('nama', 'Nama lengkap', 'type="text" maxlength="64" autocomplete="name"', 'Sesuai ijazah atau akta kelahiran.');
            $isian('nisn', 'NISN', 'type="text" inputmode="numeric" maxlength="10" pattern="[0-9]{10}"', 'Nomor Induk Siswa Nasional, 10 angka. Ada di rapor atau ijazah.');
            $isian('tempat_lahir', 'Tempat lahir', 'type="text" maxlength="64"');
            $isian('tanggal_lahir', 'Tanggal lahir', 'type="date"');
            ?>
            <span class="judul-isian" id="jk">Jenis kelamin</span>
            <div role="radiogroup" aria-labelledby="jk" class="pilihan-baris">
                <?php foreach (DAFTAR_JENIS_KELAMIN as $nilai => $label): ?>
                    <label class="pilihan"><input type="radio" name="jenis_kelamin" value="<?= e($nilai) ?>" required<?= ($d['jenis_kelamin'] ?? '') === $nilai ? ' checked' : '' ?>> <?= e($label) ?></label>
                <?php endforeach; ?>
            </div>
            <?= $salah('jenis_kelamin') ?>
            <label for="agama">Agama</label>
            <select id="agama" name="agama" required>
                <option value="">Pilih agama</option>
                <?php foreach (DAFTAR_AGAMA as $agama): ?>
                    <option<?= ($d['agama'] ?? '') === $agama ? ' selected' : '' ?>><?= e($agama) ?></option>
                <?php endforeach; ?>
            </select>
            <?= $salah('agama') ?>
        </fieldset>
        <fieldset>
            <legend>Alamat dan orang tua</legend>
            <label for="alamat">Alamat tinggal</label>
            <textarea id="alamat" name="alamat" maxlength="255" rows="3" required><?= e($d['alamat'] ?? '') ?></textarea>
            <?= $salah('alamat') ?>
            <?php
            $isian('nama_wali', 'Nama orang tua atau wali', 'type="text" maxlength="64"');
            $isian('telepon', 'Nomor HP yang aktif', 'type="tel" maxlength="15" autocomplete="tel"', 'Milik siswa atau orang tua.');
            ?>
        </fieldset>
        <fieldset>
            <legend>Sekolah dan jurusan</legend>
            <?php
            $isian('sekolah_asal', 'Asal sekolah', 'type="text" maxlength="64"');
            $isian('nilai', 'Nilai rata-rata rapor', 'type="text" inputmode="decimal" maxlength="6"', 'Contoh: 82,5');
            ?>
            <label for="jurusan_id">Jurusan yang dipilih</label>
            <select id="jurusan_id" name="jurusan_id"<?= $lengkap ? ' required' : '' ?>>
                <option value="">Pilih jurusan</option>
                <?php foreach ($jurusan as $j): ?>
                    <option value="<?= (int) $j['id'] ?>"<?= (int) ($d['jurusan_id'] ?? 0) === (int) $j['id'] ? ' selected' : '' ?>><?= e($j['nama']) ?></option>
                <?php endforeach; ?>
            </select>
            <?= $salah('jurusan_id') ?>
        </fieldset>
        <button type="submit" class="btn btn-utama"><?= e($tombol) ?></button>
        <?php if ($terkunci): ?></fieldset><?php endif; ?>
    </form>
    <?php
}

function ringkasan_data(array $s): void
{
    $baris = [
        'Nomor pendaftaran' => $s['nomor'], 'Nama' => $s['nama'], 'NISN' => $s['nisn'],
        'Tempat, tanggal lahir' => trim($s['tempat_lahir'] . ', ' . tanggal($s['tanggal_lahir']), ', '),
        'Jenis kelamin' => DAFTAR_JENIS_KELAMIN[$s['jenis_kelamin']] ?? $s['jenis_kelamin'], 'Agama' => $s['agama'],
        'Alamat' => $s['alamat'], 'Orang tua atau wali' => $s['nama_wali'], 'Nomor HP' => $s['telepon'],
        'Asal sekolah' => $s['sekolah_asal'], 'Nilai rata-rata' => $s['nilai'] === null ? null : nilai_tampil($s['nilai']), 'Jurusan' => $s['jurusan'],
    ];
    echo '<dl class="rinci">';
    foreach ($baris as $k => $v) {
        echo '<dt>' . e($k) . '</dt><dd>' . e($v === null || $v === '' ? '-' : $v) . '</dd>';
    }
    echo '</dl>';
}

function lencana(string $status): string
{
    return '<span class="lencana s-' . e($status) . '">' . e(STATUS[$status] ?? $status) . '</span>';
}
