<?php
/**
 * Kirim Konfirmasi (FR-20): isi template T2 -> catat waktu kirim -> buka WhatsApp.
 *
 * Sistem TIDAK mengirim pesan; hanya membuka tautan wa.me berisi pesan siap kirim.
 * Admin yang menekan "kirim" di WhatsApp. Waktu yang dicatat = waktu tombol ditekan.
 */
require_once __DIR__ . '/../../includes/init.php';
wajibLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    alihkan('admin/perjalanan/index.php');
}
wajibCsrf();

$idPenumpang = (int) ($_POST['id_penumpang'] ?? 0);
$pn = ambilPenumpang($pdo, $idPenumpang);
if (!$pn) {
    setFlash('galat', 'Penumpang tidak ditemukan.');
    alihkan('admin/perjalanan/index.php');
}
$kembali = 'admin/perjalanan/detail.php?id=' . (int) $pn['id_perjalanan'];

if (statusPenumpangAkhir($pn['status_penumpang'])) {
    setFlash('galat', 'Konfirmasi tidak dikirim untuk penumpang berstatus akhir.');
    alihkan($kembali);
}

$template = ambilPengaturan($pdo, 'template_t2', '');
if (trim($template) === '') {
    setFlash('galat', 'Template T2 masih kosong. Isi dulu di halaman Parameter.');
    alihkan($kembali);
}

// 1. Isi template dengan data penumpang.  2. Buat tautan wa.me ke nomor penumpang.
$pesan = isiTemplate($template, dataTemplatePenumpang($pdo, $pn));
$link  = buatLinkWa($pn['no_hp'], $pesan);

// 3. Catat waktu kirim, lalu 4. alihkan ke WhatsApp.
$sekarang = waktuSekarang();
$st = $pdo->prepare('UPDATE penumpang SET konfirmasi_dikirim_pada = ?, diupdate_pada = ? WHERE id_penumpang = ?');
$st->execute([$sekarang, $sekarang, $idPenumpang]);

alihkanKeWa($link);
