<?php
/**
 * Pusat daftar status (label + warna). Satu hal diatur di satu tempat (NFR-07).
 *
 * Fase 2 : status mobil.
 * Fase 6 : status penumpang akan ditambahkan di file ini (label, warna, transisi).
 *
 * Warna adalah nama kelas CSS 'lencana-<warna>' di assets/css/admin.css.
 */

function daftarStatusMobil(): array
{
    return [
        'dipakai_trip' => ['label' => 'Dipakai Trip',      'warna' => 'biru'],
        'tanpa_trip'   => ['label' => 'Tanpa Trip',        'warna' => 'hijau'],
        'maintenance'  => ['label' => 'Maintenance/Libur', 'warna' => 'abu'],
    ];
}

/**
 * Status perjalanan (Fase 3).
 *   'tujuan' : status yang boleh dituju dari status ini (aturan transisi, dicek di server)
 *   'aksi'   : tulisan tombol untuk MENUJU status ini
 *   'aktif'  : dihitung "aktif" untuk status mobil (perbaruiStatusMobil() memakai
 *              daftar 'terjadwal' dan 'berangkat' yang sama)
 * Status 'selesai' dan 'dibatalkan' bersifat akhir (tujuan kosong).
 */
function daftarStatusPerjalanan(): array
{
    return [
        'terjadwal'  => ['label' => 'Terjadwal',  'warna' => 'biru',  'aksi' => 'Kembalikan ke Terjadwal',
                         'aktif' => true,  'tujuan' => ['berangkat', 'dibatalkan']],
        'berangkat'  => ['label' => 'Berangkat',  'warna' => 'ungu',  'aksi' => 'Tandai Berangkat',
                         'aktif' => true,  'tujuan' => ['selesai', 'terjadwal', 'dibatalkan']],
        'selesai'    => ['label' => 'Selesai',    'warna' => 'hijau', 'aksi' => 'Tandai Selesai',
                         'aktif' => false, 'tujuan' => []],
        'dibatalkan' => ['label' => 'Dibatalkan', 'warna' => 'merah', 'aksi' => 'Batalkan Perjalanan',
                         'aktif' => false, 'tujuan' => []],
    ];
}

/** Lencana untuk nilai status_perjalanan dari database. */
function lencanaStatusPerjalanan(string $status): string
{
    $info = daftarStatusPerjalanan()[$status] ?? ['label' => $status, 'warna' => 'abu'];
    return lencana($info['label'], $info['warna']);
}

/**
 * Status penumpang (Fase 6): PUSAT ATURAN. Lencana, tombol, validasi transisi,
 * dan pemetaan kursi semuanya membaca larik ini (NFR-03, NFR-07).
 *
 *   label        : tulisan di lencana
 *   warna        : kelas 'lencana-<warna>' di admin.css
 *   kursi        : 'terisi' = kursi tetap dipegang penumpang; 'tersedia' = kursi dilepas
 *   aksi         : tulisan tombol untuk MAJU ke status ini
 *   maju         : status berikutnya pada alur normal (null = akhir)
 *   tujuan       : SEMUA status yang boleh dituju dari sini (maju, koreksi mundur, batal)
 *   wajib_alasan : true bila pindah KE status ini butuh alasan (Dibatalkan)
 *
 * Menambah status baru = tambah satu entri + sebut namanya di 'tujuan' status asalnya.
 */
function daftarStatusPenumpang(): array
{
    return [
        'belum_siap' => [
            'label' => 'Belum Siap', 'warna' => 'kuning', 'kursi' => 'terisi',
            'aksi' => 'Kembalikan ke Belum Siap', 'maju' => 'siap_berangkat',
            'tujuan' => ['siap_berangkat', 'dibatalkan'],
        ],
        'siap_berangkat' => [
            'label' => 'Siap Berangkat', 'warna' => 'hijau', 'kursi' => 'terisi',
            'aksi' => 'Tandai Siap Berangkat', 'maju' => 'sudah_dijemput',
            'tujuan' => ['sudah_dijemput', 'belum_siap', 'dibatalkan'],
        ],
        'sudah_dijemput' => [
            'label' => 'Sudah Dijemput', 'warna' => 'biru', 'kursi' => 'terisi',
            'aksi' => 'Tandai Sudah Dijemput', 'maju' => 'dalam_perjalanan',
            'tujuan' => ['dalam_perjalanan', 'siap_berangkat'],
        ],
        'dalam_perjalanan' => [
            'label' => 'Dalam Perjalanan', 'warna' => 'ungu', 'kursi' => 'terisi',
            'aksi' => 'Tandai Dalam Perjalanan', 'maju' => 'sampai_tujuan',
            'tujuan' => ['sampai_tujuan', 'sudah_dijemput'],
        ],
        'sampai_tujuan' => [
            'label' => 'Sampai Tujuan', 'warna' => 'hijautua', 'kursi' => 'terisi',
            'aksi' => 'Tandai Sampai Tujuan', 'maju' => null,
            'tujuan' => [],
        ],
        'dibatalkan' => [
            'label' => 'Dibatalkan', 'warna' => 'merah', 'kursi' => 'tersedia',
            'aksi' => 'Batalkan', 'maju' => null, 'wajib_alasan' => true,
            'tujuan' => [],
        ],
    ];
}

/** Status akhir = tidak punya tujuan lagi (Sampai Tujuan, Dibatalkan). */
function statusPenumpangAkhir(string $status): bool
{
    $daftar = daftarStatusPenumpang();
    return isset($daftar[$status]) && $daftar[$status]['tujuan'] === [];
}

/** Lencana untuk nilai status_penumpang dari database. */
function lencanaStatusPenumpang(string $status): string
{
    $info = daftarStatusPenumpang()[$status] ?? ['label' => $status, 'warna' => 'abu'];
    return lencana($info['label'], $info['warna']);
}

/** Cetak lencana HTML (sudah di-escape): lencana('Tanpa Trip', 'hijau') */
function lencana(string $label, string $warna): string
{
    return '<span class="lencana lencana-' . e($warna) . '">' . e($label) . '</span>';
}

/** Lencana untuk nilai status_mobil dari database. */
function lencanaStatusMobil(string $status): string
{
    $daftar = daftarStatusMobil();
    $info   = $daftar[$status] ?? ['label' => $status, 'warna' => 'abu'];
    return lencana($info['label'], $info['warna']);
}
