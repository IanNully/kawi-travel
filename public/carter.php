<?php
/**
 * Halaman Travel Carter (FR-07, FR-08): daftar mobil yang sedang tanpa trip,
 * lengkap dengan lokasi dan biaya carter dasar. Hanya baca.
 *
 * Tombol WhatsApp dibuat di SERVER (PHP) tanpa JavaScript, karena di sini
 * tidak ada pilihan kursi yang berubah-ubah.
 */
require_once __DIR__ . '/../includes/init.php';

// Filter lokasi dari alamat (?lokasi=Banjarmasin).
$lokasi = mb_substr(trim($_GET['lokasi'] ?? ''), 0, 50);

$daftarMobil  = mobilCarter($pdo, $lokasi);
$opsiLokasi   = opsiLokasiCarter($pdo);

// Template T3 dan nomor admin diambil dari tabel pengaturan (bisa diubah di halaman Parameter).
$t3             = ambilPengaturan($pdo, 'template_t3', '');
$namaPerusahaan = ambilPengaturan($pdo, 'nama_perusahaan', 'Kawi Travel');
$waAdmin        = ambilPengaturan($pdo, 'wa_admin', '');

$judulHalaman = 'Travel Carter';
$menuAktif    = 'carter';
$deskripsi    = 'Sewa mobil carter. Lihat mobil yang tersedia, lokasi, dan biaya dasar, lalu hubungi admin lewat WhatsApp.';
require __DIR__ . '/partials/header.php';
?>
<h1>Travel Carter</h1>
<p class="teks-redup">
    Sewa seluruh mobil untuk perjalanan Anda sendiri. Tanggal, tujuan, dan biaya akhir
    disepakati lewat WhatsApp dengan admin.
</p>

<form method="get" class="filter filter-carter">
    <div>
        <label for="lokasi">Lokasi mobil</label>
        <select id="lokasi" name="lokasi">
            <option value="">Semua kota</option>
            <?php foreach ($opsiLokasi as $kota): ?>
                <option value="<?= e($kota) ?>"<?= $lokasi === $kota ? ' selected' : '' ?>><?= e($kota) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="filter-tombol">
        <button type="submit" class="tombol">Cari</button>
        <?php if ($lokasi !== ''): ?>
            <a class="tombol tombol-abu" href="<?= e(url('public/carter.php')) ?>">Reset</a>
        <?php endif; ?>
    </div>
</form>

<?php if (!$daftarMobil): ?>
    <!-- Keadaan kosong: semua mobil sedang dipakai/maintenance, atau filter tidak cocok. -->
    <div class="kosong">
        <p><strong>
            <?= $lokasi !== ''
                ? 'Tidak ada mobil carter yang tersedia di ' . e($lokasi) . ' saat ini.'
                : 'Saat ini belum ada mobil carter yang tersedia.' ?>
        </strong></p>
        <p>Silakan hubungi admin, mungkin ada mobil lain yang bisa diatur.</p>
        <?php if ($waAdmin !== ''): ?>
            <p><a class="tombol tombol-wa"
                  href="<?= e(buatLinkWa($waAdmin, 'Halo admin ' . $namaPerusahaan . ', saya ingin menanyakan carter mobil.')) ?>"
                  target="_blank" rel="noopener">Hubungi Admin via WhatsApp</a></p>
        <?php endif; ?>
    </div>
<?php endif; ?>

<div class="daftar-jadwal">
<?php foreach ($daftarMobil as $m): ?>
    <?php
    $adaBiaya = (float) $m['biaya_carter'] > 0;

    // Isi template T3: placeholder diganti data mobil yang ditekan tombolnya.
    $pesan = isiTemplate($t3, [
        'nama_perusahaan' => $namaPerusahaan,
        'mobil'           => $m['nama_mobil'],
        'jenis'           => $m['jenis'],
        'lokasi_mobil'    => $m['lokasi_mobil'],
        'biaya_carter'    => $adaBiaya ? rupiah($m['biaya_carter']) . ' per hari' : 'sesuai kesepakatan',
    ]);
    ?>
    <article class="kartu-jadwal">
        <img class="foto-jadwal" src="<?= e(urlFotoMobil($m['foto'])) ?>" alt="Foto <?= e($m['nama_mobil']) ?>" loading="lazy">
        <div class="isi-jadwal">
            <h2><?= e($m['nama_mobil']) ?></h2>
            <p class="teks-redup"><?= e($m['jenis']) ?></p>
            <p>Lokasi mobil: <strong><?= e($m['lokasi_mobil']) ?></strong></p>
            <p class="harga">
                <?php if ($adaBiaya): ?>
                    <?= e(rupiah($m['biaya_carter'])) ?> <small>/ hari (biaya dasar)</small>
                <?php else: ?>
                    <small>Biaya sesuai kesepakatan</small>
                <?php endif; ?>
            </p>
            <?php if ($waAdmin !== ''): ?>
                <a class="tombol tombol-wa tombol-lebar" href="<?= e(buatLinkWa($waAdmin, $pesan)) ?>"
                   target="_blank" rel="noopener">Tanya Carter via WhatsApp</a>
            <?php endif; ?>
        </div>
    </article>
<?php endforeach; ?>
</div>

<?php if ($daftarMobil): ?>
    <p class="catatan">
        Biaya di atas adalah biaya dasar sebagai gambaran. Ketersediaan pada tanggal tertentu
        dan biaya akhir dipastikan admin lewat WhatsApp.
    </p>
<?php endif; ?>
<?php require __DIR__ . '/partials/footer.php'; ?>
