<?php
/**
 * Beranda publik: jadwal Travel Reguler (FR-01).
 * Hanya baca. Aturan perjalanan yang tampil ada di includes/publik.php.
 */
require_once __DIR__ . '/../includes/init.php';

// ---------- Filter dari alamat (?asal=...&tujuan=...&tanggal=...) ----------
$filter = [
    'asal'    => mb_substr(trim($_GET['asal'] ?? ''), 0, 50),
    'tujuan'  => mb_substr(trim($_GET['tujuan'] ?? ''), 0, 50),
    'tanggal' => trim($_GET['tanggal'] ?? ''),
];
$tgl = DateTime::createFromFormat('Y-m-d', $filter['tanggal']);
if (!$tgl || $tgl->format('Y-m-d') !== $filter['tanggal']) {
    $filter['tanggal'] = '';     // format salah -> abaikan filter tanggal
}

$jadwal  = jadwalPublik($pdo, $filter);
$opsi    = opsiFilterPublik($pdo);
$rentang = rentangTampilPublik($pdo);
$adaFilter = $filter['asal'] !== '' || $filter['tujuan'] !== '' || $filter['tanggal'] !== '';

$judulHalaman = 'Jadwal Travel Reguler';
$menuAktif    = 'jadwal';
require __DIR__ . '/partials/header.php';
?>
<h1>Jadwal Travel Reguler</h1>
<p class="teks-redup">Pilih jadwal, lihat mobil dan kursi, lalu hubungi admin lewat WhatsApp.</p>

<form method="get" class="filter">
    <div>
        <label for="asal">Dari</label>
        <select id="asal" name="asal">
            <option value="">Semua kota</option>
            <?php foreach ($opsi['asal'] as $kota): ?>
                <option value="<?= e($kota) ?>"<?= $filter['asal'] === $kota ? ' selected' : '' ?>><?= e($kota) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <label for="tujuan">Ke</label>
        <select id="tujuan" name="tujuan">
            <option value="">Semua kota</option>
            <?php foreach ($opsi['tujuan'] as $kota): ?>
                <option value="<?= e($kota) ?>"<?= $filter['tujuan'] === $kota ? ' selected' : '' ?>><?= e($kota) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <label for="tanggal">Tanggal</label>
        <input type="date" id="tanggal" name="tanggal" min="<?= e($rentang['dari']) ?>" max="<?= e($rentang['sampai']) ?>"
               value="<?= e($filter['tanggal']) ?>">
    </div>
    <div class="filter-tombol">
        <button type="submit" class="tombol">Cari</button>
        <?php if ($adaFilter): ?><a class="tombol tombol-abu" href="<?= e(url('public/index.php')) ?>">Reset</a><?php endif; ?>
    </div>
</form>

<?php if (!$jadwal): ?>
    <div class="kosong">
        <p><strong><?= $adaFilter ? 'Tidak ada jadwal yang cocok dengan pencarian.' : 'Belum ada jadwal yang tersedia.' ?></strong></p>
        <p>Silakan ubah pencarian atau hubungi admin lewat tombol WhatsApp di bawah halaman.</p>
    </div>
<?php endif; ?>

<div class="daftar-jadwal">
<?php foreach ($jadwal as $j): ?>
    <?php $penuh = (int) $j['sisa_kursi'] === 0; ?>
    <article class="kartu-jadwal">
        <!-- <img class="foto-jadwal" src="<?= e(urlFotoMobil($j['foto'])) ?>" alt="Foto <?= e($j['nama_mobil']) ?>" loading="lazy"> -->
        <div class="isi-jadwal">
            <h2><?= e($j['asal']) ?> &rarr; <?= e($j['tujuan']) ?></h2>
            <p class="waktu"><?= e(tanggalIndonesia($j['tanggal'])) ?> &middot; pukul <?= e(substr($j['jam'], 0, 5)) ?> WITA</p>
            <p><?= e($j['nama_mobil']) ?> <span class="teks-redup">(<?= e($j['jenis']) ?>)</span></p>
            <p class="harga"><?= e(rupiah($j['tarif_kursi'])) ?> <small>/ kursi</small></p>
            <p>
                <span class="lencana <?= $penuh ? 'lencana-merah' : 'lencana-hijau' ?>">
                    <?= $penuh ? 'Kursi penuh' : 'Sisa ' . (int) $j['sisa_kursi'] . ' kursi' ?>
                </span>
            </p>
            <a class="tombol" href="<?= e(url('public/perjalanan.php?id=' . (int) $j['id_perjalanan'])) ?>">Lihat &amp; pilih kursi</a>
        </div>
    </article>
<?php endforeach; ?>
</div>

<p class="catatan">Menampilkan jadwal sampai <?= e(tanggalIndonesia($rentang['sampai'], false)) ?>.</p>
<?php require __DIR__ . '/partials/footer.php'; ?>
