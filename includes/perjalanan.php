<?php
/**
 * Logika perjalanan yang dipakai beberapa halaman.
 * Semua mengembalikan array ['ok' => bool, 'pesan' => string] agar halaman
 * pemanggil cukup menampilkan pesannya.
 */

/** Jumlah penumpang (semua status) pada satu perjalanan. */
function hitungPenumpangPerjalanan(PDO $pdo, int $idPerjalanan): int
{
    $st = $pdo->prepare('SELECT COUNT(*) FROM penumpang WHERE id_perjalanan = ?');
    $st->execute([$idPerjalanan]);
    return (int) $st->fetchColumn();
}

/**
 * Ubah status perjalanan (FR-16). Aturan transisi dibaca dari status.php dan
 * dicek DI SINI (server), bukan hanya dengan menyembunyikan tombol.
 *
 * Efek samping, semuanya dalam satu transaksi agar tidak setengah jadi:
 *   - status perjalanan diperbarui
 *   - bila 'selesai': lokasi mobil diubah ke kota tujuan rute (FR-12)
 *   - status mobil dihitung ulang (dipakai_trip / tanpa_trip)
 */
function ubahStatusPerjalanan(PDO $pdo, int $idPerjalanan, string $statusBaru): array
{
    $daftar = daftarStatusPerjalanan();
    if (!isset($daftar[$statusBaru])) {
        return ['ok' => false, 'pesan' => 'Status tujuan tidak dikenal.'];
    }

    $st = $pdo->prepare(
        'SELECT p.id_perjalanan, p.id_mobil, p.status_perjalanan, r.tujuan
           FROM perjalanan p JOIN rute r ON r.id_rute = p.id_rute
          WHERE p.id_perjalanan = ?'
    );
    $st->execute([$idPerjalanan]);
    $p = $st->fetch();
    if (!$p) {
        return ['ok' => false, 'pesan' => 'Perjalanan tidak ditemukan.'];
    }

    $lama = $p['status_perjalanan'];
    if (!in_array($statusBaru, $daftar[$lama]['tujuan'] ?? [], true)) {
        return ['ok' => false, 'pesan' => 'Perubahan status dari ' . ($daftar[$lama]['label'] ?? $lama)
                . ' ke ' . $daftar[$statusBaru]['label'] . ' tidak diizinkan.'];
    }

    try {
        $pdo->beginTransaction();

        $up = $pdo->prepare('UPDATE perjalanan SET status_perjalanan = ? WHERE id_perjalanan = ?');
        $up->execute([$statusBaru, $idPerjalanan]);

        if ($statusBaru === 'selesai') {
            // Mobil sekarang berada di kota tujuan. Admin tetap bisa mengubahnya manual di form mobil.
            $lok = $pdo->prepare('UPDATE mobil SET lokasi_mobil = ? WHERE id_mobil = ?');
            $lok->execute([$p['tujuan'], $p['id_mobil']]);
        }

        perbaruiStatusMobil($pdo, (int) $p['id_mobil']);
        $pdo->commit();
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['ok' => false, 'pesan' => 'Terjadi kesalahan database saat mengubah status perjalanan.'];
    }

    return ['ok' => true, 'pesan' => 'Status perjalanan menjadi ' . $daftar[$statusBaru]['label'] . '.'];
}
