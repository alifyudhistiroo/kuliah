<?php

/**
 * TransaksiHelper
 *
 * Kumpulan fungsi perhitungan tambahan pada proses checkout:
 * - PPN 12% dari total harga (tidak termasuk ongkir)
 * - Biaya admin berjenjang berdasarkan total harga
 * - Diskon kupon promo berdasarkan kode kupon yang diinput pelanggan
 *
 * Semua fungsi murni menerima total harga (dan kupon) lalu mengembalikan
 * nilai rupiah (bukan persentase), sehingga tinggal dijumlahkan/dikurangkan
 * langsung ke perhitungan grand total di controller.
 */

if (! function_exists('hitung_ppn')) {
    /**
     * Menghitung PPN sebesar 12% dari total harga pembelian (tidak termasuk ongkir).
     *
     * @param float $total_harga Total harga barang sebelum ongkir
     * @return float Nilai PPN dalam rupiah
     */
    function hitung_ppn(float $total_harga): float
    {
        $tarif_ppn = 0.12; // 12%

        return $total_harga * $tarif_ppn;
    }
}

if (! function_exists('hitung_biaya_admin')) {
    /**
     * Menghitung biaya admin berdasarkan total harga pembelian dengan tarif berjenjang:
     * - <= Rp 15.000.000        : 0.5%
     * - Rp 15.000.001 - 35.000.000 : 0.7%
     * - > Rp 35.000.000         : 0.9%
     *
     * @param float $total_harga Total harga barang sebelum ongkir
     * @return float Nilai biaya admin dalam rupiah
     */
    function hitung_biaya_admin(float $total_harga): float
    {
        if ($total_harga <= 15000000) {
            $tarif = 0.005; // 0.5%
        } elseif ($total_harga <= 35000000) {
            $tarif = 0.007; // 0.7%
        } else {
            $tarif = 0.009; // 0.9%
        }

        return $total_harga * $tarif;
    }
}

if (! function_exists('hitung_diskon_kupon')) {
    /**
     * Menghitung diskon kupon promo berdasarkan kode kupon yang diinput pelanggan.
     * Diskon dihitung dari total harga pembelian (sebelum PPN dan biaya admin).
     * Jika kode kupon tidak valid/kosong, diskon = 0.
     *
     * @param float       $total_harga Total harga barang sebelum ongkir
     * @param string|null $kupon_code  Kode kupon yang diinput pelanggan
     * @return float Nilai diskon kupon dalam rupiah
     */
    function hitung_diskon_kupon(float $total_harga, ?string $kupon_code): float
    {
        $daftar_kupon = [
            'HEMAT20'  => 0.20, // 20%
            'HEMAT30'  => 0.30, // 30%
            'MEMBER25' => 0.25, // 25%
        ];

        if (empty($kupon_code)) {
            return 0.0;
        }

        $kupon_code = strtoupper(trim($kupon_code));

        if (! array_key_exists($kupon_code, $daftar_kupon)) {
            return 0.0;
        }

        return $total_harga * $daftar_kupon[$kupon_code];
    }
}
