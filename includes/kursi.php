<?php
/**
 * Kursi perjalanan (FR-13, FR-14, FR-15).
 *
 * Tata letak kursi dibaca dari config/app.php ('tata_letak_kursi'),
 * mengubah jumlah/kode kursi tidak menyentuh file ini.
 */

/**
 * Buat semua kursi untuk satu perjalanan: D1, T1, T2, T3, B1, B2 (menurut konfigurasi).
 *
 * PENTING: fungsi ini TIDAK membuka transaksi sendiri. Pemanggil yang membungkusnya
 * (beginTransaction ... commit) bersama INSERT perjalanan, supaya perjalanan dan
 * kursinya tersimpan sepaket: tidak ada perjalanan dengan kursi setengah jadi.
 */
function buatKursiPerjalanan(PDO $pdo, int $idPerjalanan): void
{
    $tata = (require __DIR__ . '/../config/app.php')['tata_letak_kursi'];

    $st = $pdo->prepare(
        "INSERT INTO kursi_perjalanan (id_perjalanan, nomor_kursi, zona, status_kursi)
         VALUES (?, ?, ?, 'tersedia')"
    );

    // Perulangan bersarang: tiap zona -> nomor 1..jumlah -> awalan + nomor (mis. 'T' . 2 = 'T2').
    foreach ($tata as $zona => $konfig) {
        for ($i = 1; $i <= $konfig['jumlah']; $i++) {
            $st->execute([$idPerjalanan, $konfig['awalan'] . $i, $zona]);
        }
    }
}

/**
 * Ambil kursi satu perjalanan, dikelompokkan per zona sesuai urutan tata letak:
 *   ['depan' => [kursi, ...], 'tengah' => [...], 'belakang' => [...]]
 * Tiap kursi membawa 'nama_penumpang' (null bila kosong), dipakai di peta kursi admin.
 */
function ambilKursiPerZona(PDO $pdo, int $idPerjalanan): array
{
    $tata = (require __DIR__ . '/../config/app.php')['tata_letak_kursi'];

    $st = $pdo->prepare(
        'SELECT k.*, p.nama AS nama_penumpang
           FROM kursi_perjalanan k
           LEFT JOIN penumpang p ON p.id_penumpang = k.id_penumpang
          WHERE k.id_perjalanan = ?
          ORDER BY k.id_kursi'
    );
    $st->execute([$idPerjalanan]);

    // Siapkan zona sesuai urutan konfigurasi dulu, lalu isi.
    $hasil = [];
    foreach (array_keys($tata) as $zona) {
        $hasil[$zona] = [];
    }
    foreach ($st as $kursi) {
        $hasil[$kursi['zona']][] = $kursi;
    }
    return $hasil;
}
