<?php
/**
 * Memproses tombol ubah status penumpang (FR-19).
 * Seluruh aturan ada di ubahStatusPenumpang() (includes/penumpang.php) yang
 * membaca includes/status.php. Halaman ini hanya meneruskan kiriman form.
 */
require_once __DIR__ . '/../../includes/init.php';
wajibLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    alihkan('admin/perjalanan/index.php');
}
wajibCsrf();

$idPenumpang = (int) ($_POST['id_penumpang'] ?? 0);

$st = $pdo->prepare('SELECT id_perjalanan FROM penumpang WHERE id_penumpang = ?');
$st->execute([$idPenumpang]);
$idPerjalanan = $st->fetchColumn();

if ($idPerjalanan === false) {
    setFlash('galat', 'Penumpang tidak ditemukan.');
    alihkan('admin/perjalanan/index.php');
}

$hasil = ubahStatusPenumpang(
    $pdo,
    $idPenumpang,
    (string) ($_POST['status_baru'] ?? ''),
    (string) ($_POST['alasan'] ?? '')
);
setFlash($hasil['ok'] ? 'sukses' : 'galat', $hasil['pesan']);

alihkan('admin/perjalanan/detail.php?id=' . (int) $idPerjalanan);
