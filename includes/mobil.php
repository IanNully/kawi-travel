<?php
/**
 * Logika status mobil otomatis (FR-12).
 *
 * Aturan (satu-satunya tempat yang menghitung status mobil):
 *   - maintenance               -> tidak pernah diubah otomatis
 *   - punya perjalanan aktif    -> dipakai_trip
 *   - tidak punya               -> tanpa_trip
 * "Aktif" = status_perjalanan 'terjadwal' atau 'berangkat'.
 *
 * Fase 2 memakainya di form mobil; Fase 3 memanggilnya lagi setiap
 * perjalanan dibuat, diubah, dihapus, atau berganti status.
 */

/** Jumlah perjalanan aktif (terjadwal/berangkat) milik satu mobil. */
function hitungPerjalananAktif(PDO $pdo, int $idMobil): int
{
    $st = $pdo->prepare(
        "SELECT COUNT(*) FROM perjalanan
          WHERE id_mobil = ? AND status_perjalanan IN ('terjadwal','berangkat')"
    );
    $st->execute([$idMobil]);
    return (int) $st->fetchColumn();
}

/** Hitung ulang dan simpan status mobil. Panggil setiap ada perubahan pada perjalanan. */
function perbaruiStatusMobil(PDO $pdo, int $idMobil): void
{
    // 1. Mobil maintenance dibiarkan; hanya admin yang boleh mengubahnya.
    $st = $pdo->prepare('SELECT status_mobil FROM mobil WHERE id_mobil = ?');
    $st->execute([$idMobil]);
    $sekarang = $st->fetchColumn();
    if ($sekarang === false || $sekarang === 'maintenance') {
        return;
    }

    // 2-3. Hitung perjalanan aktif lalu tentukan status barunya.
    $baru = hitungPerjalananAktif($pdo, $idMobil) > 0 ? 'dipakai_trip' : 'tanpa_trip';

    // 4. Simpan.
    $up = $pdo->prepare('UPDATE mobil SET status_mobil = ? WHERE id_mobil = ?');
    $up->execute([$baru, $idMobil]);
}
