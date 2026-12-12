<?php
/**
 * Halaman Parameter (FR-21): semua baris tabel `pengaturan` tampil sebagai form.
 * Parameter baru yang di-INSERT ke tabel otomatis muncul di sini.
 */
require_once __DIR__ . '/../includes/init.php';
wajibLogin();

// Label dan petunjuk per kunci. Kunci yang belum terdaftar di sini tetap tampil
// (memakai nama kuncinya sebagai label), jadi menambah parameter tidak merusak halaman.
$info = [
    'nama_perusahaan'   => ['Nama perusahaan', 'Tampil di pesan WhatsApp sebagai {nama_perusahaan}.'],
    'wa_admin'          => ['Nomor WhatsApp admin', 'Boleh ditulis 0812..., +62 812..., atau 62812.... Disimpan dalam format 62812....'],
    'batas_hari_tampil' => ['Batas hari tampil jadwal', 'Jadwal publik hanya menampilkan perjalanan sampai sekian hari ke depan (1-365).'],
    'template_t1'       => ['Template T1: pelanggan ke admin (reguler)', ''],
    'template_t2'       => ['Template T2: admin ke penumpang (konfirmasi)', ''],
    'template_t3'       => ['Template T3: pelanggan ke admin (carter)', ''],
];

$placeholder = [
    '{nama}', '{asal}', '{tujuan}', '{tanggal}', '{jam}', '{mobil}', '{jenis}', '{kursi}', '{jumlah_kursi}',
    '{titik_jemput}', '{estimasi_biaya}', '{lokasi_mobil}', '{biaya_carter}', '{nama_perusahaan}',
];

$semua = semuaPengaturan($pdo);
$lama  = ambilInputLama();   // isian sebelumnya bila validasi gagal

$judulHalaman = 'Parameter';
$menuAktif    = 'parameter';
require __DIR__ . '/partials/header.php';
?>
<form method="post" action="<?= e(url('admin/parameter_simpan.php')) ?>" class="kartu">
    <?= inputCsrf() ?>

    <?php foreach ($semua as $kunci => $nilaiDb): ?>
        <?php
        $nilai   = is_string($lama[$kunci] ?? null) ? $lama[$kunci] : $nilaiDb;
        $label   = $info[$kunci][0] ?? $kunci;
        $petunjuk = $info[$kunci][1] ?? '';
        $adalahTemplate = str_starts_with($kunci, 'template_');
        $idInput = 'p_' . $kunci;
        ?>
        <label for="<?= e($idInput) ?>"><?= e($label) ?></label>

        <?php if ($adalahTemplate): ?>
            <textarea id="<?= e($idInput) ?>" name="nilai[<?= e($kunci) ?>]" required maxlength="2000"><?= e($nilai) ?></textarea>
        <?php elseif ($kunci === 'batas_hari_tampil'): ?>
            <input type="number" id="<?= e($idInput) ?>" name="nilai[<?= e($kunci) ?>]" min="1" max="365" required value="<?= e($nilai) ?>">
        <?php else: ?>
            <input type="text" id="<?= e($idInput) ?>" name="nilai[<?= e($kunci) ?>]" maxlength="255" required value="<?= e($nilai) ?>">
        <?php endif; ?>

        <?php if ($petunjuk !== ''): ?><p class="bantuan"><?= e($petunjuk) ?></p><?php endif; ?>
    <?php endforeach; ?>

    <h2>Placeholder untuk template</h2>
    <p class="bantuan">
        Tulis di dalam template, nanti diganti otomatis dengan data sebenarnya:
        <code><?= e(implode(' ', $placeholder)) ?></code>
    </p>

    <div class="bar-tombol">
        <button type="submit" class="tombol">Simpan Semua</button>
    </div>
</form>
<?php require __DIR__ . '/partials/footer.php'; ?>
