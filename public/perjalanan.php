<?php
/**
 * Detail perjalanan publik (FR-02 s/d FR-05): foto mobil, tarif, peta kursi,
 * pilih kursi di layar (JavaScript, TIDAK disimpan), dan tombol WhatsApp.
 */
require_once __DIR__ . '/../includes/init.php';

$id = (int) ($_GET['id'] ?? 0);
$p  = perjalananPublik($pdo, $id);

if (!$p) {
    // Tidak ada, sudah lewat, bukan 'terjadwal', atau di luar batas hari tampil.
    http_response_code(404);
    $judulHalaman = 'Perjalanan tidak tersedia';
    $menuAktif    = 'jadwal';
    require __DIR__ . '/partials/header.php';
    ?>
    <div class="kosong">
        <p><strong>Perjalanan ini tidak tersedia.</strong></p>
        <p>Mungkin jadwalnya sudah lewat atau dibatalkan.</p>
        <p><a class="tombol" href="<?= e(url('public/index.php')) ?>">Lihat jadwal lain</a></p>
    </div>
    <?php
    require __DIR__ . '/partials/footer.php';
    exit;
}

// Kursi dikelompokkan per zona (depan, tengah, belakang) sesuai config/app.php.
$kursiPerZona = ambilKursiPerZona($pdo, (int) $p['id_perjalanan']);

// ---------- Siapkan pesan WhatsApp (T1) ----------
// PHP mengisi data perjalanan yang tetap. {kursi}, {jumlah_kursi}, {estimasi_biaya}
// sengaja dibiarkan: diisi JavaScript saat pelanggan memilih kursi.
$t1   = ambilPengaturan($pdo, 'template_t1', '');
$data = [
    'nama_perusahaan' => ambilPengaturan($pdo, 'nama_perusahaan', 'Kawi Travel'),
    'asal'            => $p['asal'],
    'tujuan'          => $p['tujuan'],
    'tanggal'         => tanggalIndonesia($p['tanggal']),
    'jam'             => substr($p['jam'], 0, 5),
    'mobil'           => $p['nama_mobil'],
    'jenis'           => $p['jenis'],
];
$templateSebagian = isiTemplate($t1, $data);                       // untuk JavaScript
$waAdmin          = ambilPengaturan($pdo, 'wa_admin', '');
// Tautan awal (belum ada kursi dipilih). Sudah benar sendiri bila JavaScript mati.
$linkAwal         = $waAdmin !== '' ? buatLinkWa($waAdmin, pesanReguler($t1, $data)) : '#';

$penuh = (int) $p['sisa_kursi'] === 0;

$judulHalaman = $p['asal'] . ' → ' . $p['tujuan'] . ', ' . tanggalIndonesia($p['tanggal'], false);
$menuAktif    = 'jadwal';
$deskripsi    = 'Travel ' . $p['asal'] . ' ke ' . $p['tujuan'] . ' ' . tanggalIndonesia($p['tanggal']) . '. Lihat kursi dan pesan lewat WhatsApp.';
require __DIR__ . '/partials/header.php';
?>
<p><a href="<?= e(url('public/index.php')) ?>">&larr; Kembali ke jadwal</a></p>

<h1><?= e($p['asal']) ?> &rarr; <?= e($p['tujuan']) ?></h1>

<div class="detail">
    <img class="foto-detail" src="<?= e(urlFotoMobil($p['foto'])) ?>" alt="Foto <?= e($p['nama_mobil']) ?>">

    <dl class="rincian">
        <dt>Berangkat</dt><dd><?= e(tanggalIndonesia($p['tanggal'])) ?>, pukul <?= e(substr($p['jam'], 0, 5)) ?> WITA</dd>
        <dt>Mobil</dt><dd><?= e($p['nama_mobil']) ?> (<?= e($p['jenis']) ?>)</dd>
        <?php if (!empty($p['estimasi_durasi'])): ?>
            <dt>Durasi</dt><dd><?= e($p['estimasi_durasi']) ?></dd>
        <?php endif; ?>
        <dt>Tarif</dt><dd><strong><?= e(rupiah($p['tarif_kursi'])) ?></strong> per kursi</dd>
        <?php if ((float) $p['biaya_kursi_depan'] > 0): ?>
            <dt>Kursi depan</dt><dd>tambahan <?= e(rupiah($p['biaya_kursi_depan'])) ?></dd>
        <?php endif; ?>
        <dt>Kursi</dt>
        <dd><span class="lencana <?= $penuh ? 'lencana-merah' : 'lencana-hijau' ?>">
            <?= $penuh ? 'Penuh' : 'Sisa ' . (int) $p['sisa_kursi'] . ' kursi' ?></span></dd>
        <?php if (!empty($p['catatan'])): ?>
            <dt>Catatan</dt><dd><?= e($p['catatan']) ?></dd>
        <?php endif; ?>
    </dl>
</div>

<h2>Pilih kursi</h2>
<p class="teks-redup">Ketuk kursi yang tersedia. Pilihan ini hanya tampil di layar Anda dan belum memesan apa pun.</p>

<!-- Semua data yang dibutuhkan JavaScript ada di atribut data-*, jadi tidak perlu meminta data ke server. -->
<section id="pemilih-kursi" class="pemilih"
         data-tarif="<?= e((string) (float) $p['tarif_kursi']) ?>"
         data-biaya-depan="<?= e((string) (float) $p['biaya_kursi_depan']) ?>"
         data-wa="<?= e(normalisasiHp($waAdmin)) ?>"
         data-template="<?= e($templateSebagian) ?>">

    <div class="peta">
        <div class="peta-depan">Depan</div>
        <?php foreach ($kursiPerZona as $zona => $daftarKursi): ?>
            <div class="peta-baris">
                <?php foreach ($daftarKursi as $k): ?>
                    <?php $terisi = $k['status_kursi'] === 'terisi'; ?>
                    <button type="button"
                            class="kursi-btn<?= $terisi ? ' terisi' : '' ?>"
                            data-kode="<?= e($k['nomor_kursi']) ?>"
                            data-zona="<?= e($zona) ?>"
                            aria-pressed="false"
                            <?= $terisi ? 'disabled' : '' ?>>
                        <strong><?= e($k['nomor_kursi']) ?></strong>
                        <small><?= $terisi ? 'Terisi' : 'Tersedia' ?></small>
                    </button>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
        <div class="legenda">
            <span><i class="kotak-legenda tersedia"></i> Tersedia</span>
            <span><i class="kotak-legenda dipilih"></i> Dipilih</span>
            <span><i class="kotak-legenda terisi"></i> Terisi</span>
        </div>
    </div>

    <div class="ringkasan">
        <p>Kursi dipilih: <strong id="ringkasan-kursi">belum memilih kursi</strong></p>
        <p>Estimasi biaya: <strong id="ringkasan-biaya">belum dihitung</strong></p>
        <p class="catatan">Estimasi hanya informasi. Biaya akhir dikonfirmasi admin.</p>

        <?php if ($waAdmin !== ''): ?>
            <a id="tombol-wa" class="tombol tombol-wa tombol-lebar" href="<?= e($linkAwal) ?>" target="_blank" rel="noopener">
                Hubungi Admin via WhatsApp Dengan Detail Pemesanan</a>
        <?php else: ?>
            <p class="pesan-galat">Nomor WhatsApp admin belum diatur.</p>
        <?php endif; ?>
    </div>
</section>

<script src="<?= e(url('assets/js/pemilih-kursi.js')) ?>"></script>
<?php require __DIR__ . '/partials/footer.php'; ?>
