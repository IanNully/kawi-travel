<?php
/**
 * Pembuat pesan dan tautan WhatsApp (tanpa WhatsApp API: hanya tautan wa.me).
 *
 * Fase 4 : pesan T1 (pelanggan -> admin, reguler)
 * Fase 5 : pesan T3 (carter) memakai fungsi yang sama
 * Fase 6 : pesan T2 (admin -> penumpang) memakai fungsi yang sama
 */

/**
 * Ganti placeholder {nama} di template dengan nilainya.
 *   isiTemplate('Halo {nama}', ['nama' => 'Rina'])  ->  'Halo Rina'
 * Placeholder yang TIDAK ada di $data dibiarkan apa adanya. Fase 4 memanfaatkan
 * ini: PHP mengisi data perjalanan, lalu {kursi} dan {estimasi_biaya} diisi
 * JavaScript saat pelanggan memilih kursi.
 *
 * Menambah placeholder baru = cukup menambah satu pasangan di $data oleh pemanggil.
 */
function isiTemplate(string $template, array $data): string
{
    $cari = [];
    $ganti = [];
    foreach ($data as $kunci => $nilai) {
        $cari[]  = '{' . $kunci . '}';
        $ganti[] = (string) $nilai;
    }
    return str_replace($cari, $ganti, $template);
}

/**
 * Tautan WhatsApp: https://wa.me/628xxx?text=<pesan di-URL-encode>
 * Nomor dinormalisasi dulu (08xx -> 628xx).
 */
function buatLinkWa(string $hp, string $pesan): string
{
    return 'https://wa.me/' . normalisasiHp($hp) . '?text=' . rawurlencode($pesan);
}

/**
 * Alihkan browser ke tautan WhatsApp (alamat LUAR situs), lalu hentikan skrip.
 * Hanya alamat wa.me yang diterima, supaya fungsi ini tidak bisa disalahgunakan
 * menjadi pengalih ke situs sembarangan (open redirect).
 */
function alihkanKeWa(string $link): void
{
    if (!str_starts_with($link, 'https://wa.me/')) {
        http_response_code(400);
        exit('Tautan tidak valid.');
    }
    header('Location: ' . $link);
    exit;
}

/**
 * Isi awal pesan T1 untuk halaman detail, sebelum pelanggan memilih kursi.
 * Dipakai sebagai nilai awal tombol (juga bila JavaScript mati). Aturan teksnya
 * HARUS sama dengan fungsi buatPesan() di assets/js/pemilih-kursi.js.
 *
 * @param array $kursi daftar kode kursi terpilih (kosong = belum memilih)
 */
function pesanReguler(string $template, array $data, array $kursi = [], ?float $estimasi = null): string
{
    $data['kursi']          = $kursi ? implode(', ', $kursi) : 'belum memilih kursi';
    $data['jumlah_kursi']   = (string) count($kursi);
    $data['estimasi_biaya'] = $estimasi !== null ? rupiah($estimasi) : 'belum dihitung';

    $pesan = isiTemplate($template, $data);

    // Belum ada kursi -> buang kurung "(0 kursi)" yang terasa janggal setelah "belum memilih kursi".
    if (!$kursi) {
        $pesan = preg_replace('/\s*\(0 kursi\)/u', '', $pesan);
    }
    return $pesan;
}
