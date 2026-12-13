<?php
/**
 * Hapus penumpang. Kursinya dilepas dulu oleh hapusPenumpang() (includes/penumpang.php).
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
    setFlash('galat', 'Penumpang tidak ditemukan atau sudah dihapus.');
    alihkan('admin/perjalanan/index.php');
}

$hasil = hapusPenumpang($pdo, $idPenumpang);
setFlash($hasil['ok'] ? 'sukses' : 'galat', $hasil['pesan']);

alihkan('admin/perjalanan/detail.php?id=' . (int) $idPerjalanan);
