<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Batas Luas Tanam
    |--------------------------------------------------------------------------
    |
    | Batas luas tanam per petani per musim tanam: 2 ha = 20.000 m².
    | Disimpan dalam m² (bilangan bulat) agar perhitungan bebas galat desimal.
    |
    | Identitas poktan (nama, desa, kecamatan, dst.) tidak lagi disimpan di sini,
    | melainkan di tabel poktan karena setiap poktan punya identitas sendiri.
    |
    */

    'batas_luas_m2' => 20000,

    /*
    |--------------------------------------------------------------------------
    | Batas Pengambilan Sisa Kuota
    |--------------------------------------------------------------------------
    |
    | Format "BB-HH" (bulan-hari) pada tahun RDKK. Setelah tanggal ini,
    | sisa kuota yang belum ditebus dianggap hangus. Ubah lewat .env:
    | POKTAN_BATAS_PENGAMBILAN_SISA=12-15
    |
    */

    'batas_pengambilan_sisa' => env('POKTAN_BATAS_PENGAMBILAN_SISA', '11-30'),
    
    /*
    |--------------------------------------------------------------------------
    | Pola Tanam Bawaan
    |--------------------------------------------------------------------------
    |
    | Pola yang dipakai poktan saat menyusun ajuan RDKK: komoditas semua petani
    | disamaratakan per musim tanam (wawancara ketua Poktan Cangkringmalang).
    | Hanya menjadi pilihan awal pada formulir "Terapkan Pola Tanam".
    |
    */

    'pola_tanam_bawaan' => [1 => 'Padi', 2 => 'Padi', 3 => 'Jagung'],

];