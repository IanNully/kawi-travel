/**
 * Pemilih kursi di halaman detail publik (FR-04, FR-05).
 *
 * Yang dilakukan: klik kursi -> tandai/batal tandai -> hitung estimasi biaya
 * -> bentuk ulang tautan WhatsApp.
 * Yang TIDAK dilakukan: tidak ada fetch/form ke server. Tidak ada yang tersimpan.
 *
 * Data dibaca dari atribut data-* pada #pemilih-kursi (diisi PHP):
 *   data-tarif, data-biaya-depan, data-wa, data-template
 */
(function () {
    'use strict';

    var wadah = document.getElementById('pemilih-kursi');
    if (!wadah) { return; }

    var tarif       = Number(wadah.dataset.tarif) || 0;
    var biayaDepan  = Number(wadah.dataset.biayaDepan) || 0;
    var nomorWa     = wadah.dataset.wa || '';
    var template    = wadah.dataset.template || '';

    var semuaKursi  = Array.prototype.slice.call(wadah.querySelectorAll('.kursi-btn'));
    var teksKursi   = document.getElementById('ringkasan-kursi');
    var teksBiaya   = document.getElementById('ringkasan-biaya');
    var tombolWa    = document.getElementById('tombol-wa');

    /** 350000 -> "Rp 350.000" (ditulis manual agar sama di semua browser). */
    function rupiah(angka) {
        return 'Rp ' + String(Math.round(angka)).replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }

    /** Kursi yang sedang dipilih, urutannya mengikuti urutan di peta (bukan urutan klik). */
    function kursiDipilih() {
        return semuaKursi.filter(function (k) { return k.classList.contains('dipilih'); });
    }

    /** estimasi = jumlah kursi x tarif, ditambah biaya kursi depan SEKALI bila ada kursi depan. */
    function hitungBiaya(daftar) {
        if (daftar.length === 0) { return 0; }
        var adaDepan = daftar.some(function (k) { return k.dataset.zona === 'depan'; });
        return daftar.length * tarif + (adaDepan ? biayaDepan : 0);
    }

    /**
     * Isi placeholder yang tersisa di template. Aturannya HARUS sama dengan
     * pesanReguler() di includes/wa.php.
     */
    function buatPesan(daftar) {
        var kode  = daftar.map(function (k) { return k.dataset.kode; });
        var ada   = kode.length > 0;

        var pesan = template
            .split('{kursi}').join(ada ? kode.join(', ') : 'belum memilih kursi')
            .split('{jumlah_kursi}').join(String(kode.length))
            .split('{estimasi_biaya}').join(ada ? rupiah(hitungBiaya(daftar)) : 'belum dihitung');

        // Belum ada kursi: buang "(0 kursi)" yang janggal.
        if (!ada) { pesan = pesan.replace(/\s*\(0 kursi\)/g, ''); }
        return pesan;
    }

    function perbarui() {
        var daftar = kursiDipilih();
        var ada    = daftar.length > 0;

        teksKursi.textContent = ada
            ? daftar.map(function (k) { return k.dataset.kode; }).join(', ')
            : 'belum memilih kursi';
        teksBiaya.textContent = ada ? rupiah(hitungBiaya(daftar)) : 'belum dihitung';

        if (tombolWa && nomorWa) {
            // encodeURIComponent mengubah spasi, baris baru, dan simbol agar aman di alamat.
            tombolWa.href = 'https://wa.me/' + nomorWa + '?text=' + encodeURIComponent(buatPesan(daftar));
        }
    }

    // Satu pendengar untuk seluruh peta (event delegation).
    wadah.addEventListener('click', function (e) {
        var tombol = e.target.closest ? e.target.closest('.kursi-btn') : null;
        if (!tombol || tombol.disabled) { return; }   // kursi terisi tidak bisa dipilih

        var aktif = tombol.classList.toggle('dipilih');
        tombol.setAttribute('aria-pressed', aktif ? 'true' : 'false');
        perbarui();
    });

    perbarui();
}());
