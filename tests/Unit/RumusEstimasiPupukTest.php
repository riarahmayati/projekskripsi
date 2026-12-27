<?php

use App\Services\EstimasiPupuk;

/*
| Pengujian rumus inti dengan SELURUH angka pada PDF RDKK 2026 Poktan Cangkringmalang.
| Setiap baris: [luas per musim tanam (m²), Urea pada PDF (kg), NPK pada PDF (kg)].
| Padi: luas per MT = kolom "Rencana Tanam" ÷ 2 (MT 1 dan MT 2). Jagung: MT 3.
| Nama petani tidak dicantumkan; nomor mengikuti nomor urut pada PDF.
*/

dataset('rdkk_padi_2026', [
    'Padi no. 1' => [3400, 93, 85],
    'Padi no. 2' => [5400, 148, 135],
    'Padi no. 3' => [1400, 38, 35],
    'Padi no. 4' => [5500, 151, 137],
    'Padi no. 5' => [10700, 294, 267],
    'Padi no. 6' => [2800, 77, 70],
    'Padi no. 7' => [3200, 88, 80],
    'Padi no. 8' => [5200, 143, 130],
    'Padi no. 9' => [1800, 49, 45],
    'Padi no. 10' => [2500, 68, 62],
    'Padi no. 11' => [6600, 181, 165],
    'Padi no. 12' => [9600, 264, 240],
    'Padi no. 13' => [10500, 288, 262],
    'Padi no. 14' => [2600, 71, 65],
    'Padi no. 15' => [10800, 297, 270],
    'Padi no. 16' => [2600, 71, 65],
    'Padi no. 17' => [4000, 110, 100],
    'Padi no. 18' => [3300, 90, 82],
    'Padi no. 19' => [1800, 49, 45],
    'Padi no. 20' => [5900, 162, 147],
    'Padi no. 21' => [13500, 371, 337],
    'Padi no. 22' => [14000, 385, 350],
    'Padi no. 23' => [1700, 46, 42],
    'Padi no. 24' => [1800, 49, 45],
    'Padi no. 25' => [7000, 192, 175],
    'Padi no. 26' => [8300, 228, 207],
    'Padi no. 27' => [13000, 357, 325],
    'Padi no. 28' => [1300, 35, 32],
    'Padi no. 29' => [6900, 189, 172],
    'Padi no. 30' => [19000, 522, 475],
    'Padi no. 31' => [6500, 178, 162],
    'Padi no. 32' => [2600, 71, 65],
    'Padi no. 33' => [2000, 55, 50],
    'Padi no. 34' => [6400, 176, 160],
    'Padi no. 35' => [2600, 71, 65],
    'Padi no. 36' => [1100, 30, 27],
    'Padi no. 37' => [6200, 170, 155],
    'Padi no. 38' => [1400, 38, 35],
    'Padi no. 39' => [4400, 121, 110],
    'Padi no. 40' => [1400, 38, 35],
    'Padi no. 41' => [4300, 118, 107],
    'Padi no. 42' => [2900, 79, 72],
    'Padi no. 43' => [8400, 231, 210],
    'Padi no. 44' => [19000, 522, 475],
    'Padi no. 45' => [2600, 71, 65],
    'Padi no. 46' => [2400, 66, 60],
    'Padi no. 47' => [18200, 500, 455],
    'Padi no. 48' => [2200, 60, 55],
    'Padi no. 49' => [9200, 253, 230],
    'Padi no. 50' => [2600, 71, 65],
    'Padi no. 51' => [6800, 187, 170],
    'Padi no. 52' => [5600, 154, 140],
]);

dataset('rdkk_jagung_2026', [
    'Jagung no. 1' => [3400, 85, 102],
    'Jagung no. 2' => [5400, 135, 162],
    'Jagung no. 3' => [1400, 35, 42],
    'Jagung no. 4' => [5500, 137, 165],
    'Jagung no. 5' => [10700, 267, 321],
    'Jagung no. 6' => [2800, 70, 84],
    'Jagung no. 7' => [3200, 80, 96],
    'Jagung no. 8' => [5200, 130, 156],
    'Jagung no. 9' => [1800, 45, 54],
    'Jagung no. 10' => [2500, 62, 75],
    'Jagung no. 11' => [6600, 165, 198],
    'Jagung no. 12' => [9600, 240, 288],
    'Jagung no. 13' => [10500, 262, 315],
    'Jagung no. 14' => [2600, 65, 78],
    'Jagung no. 15' => [10800, 270, 324],
    'Jagung no. 16' => [2600, 65, 78],
    'Jagung no. 17' => [4000, 100, 120],
    'Jagung no. 18' => [3300, 82, 99],
    'Jagung no. 19' => [1800, 45, 54],
    'Jagung no. 20' => [5900, 147, 177],
    'Jagung no. 21' => [13500, 337, 405],
    'Jagung no. 22' => [14000, 350, 420],
    'Jagung no. 23' => [1700, 42, 51],
    'Jagung no. 24' => [1800, 45, 54],
    'Jagung no. 25' => [7000, 175, 210],
    'Jagung no. 26' => [8300, 207, 249],
    'Jagung no. 27' => [13000, 325, 390],
    'Jagung no. 28' => [1300, 32, 39],
    'Jagung no. 29' => [6900, 172, 207],
    'Jagung no. 30' => [19000, 475, 570],
    'Jagung no. 31' => [6500, 162, 195],
    'Jagung no. 32' => [2600, 65, 78],
    'Jagung no. 33' => [2000, 50, 60],
    'Jagung no. 34' => [6400, 160, 192],
    'Jagung no. 35' => [2600, 65, 78],
    'Jagung no. 36' => [1100, 27, 33],
    'Jagung no. 37' => [6200, 155, 186],
    'Jagung no. 38' => [1400, 35, 42],
    'Jagung no. 39' => [4400, 110, 132],
    'Jagung no. 40' => [1400, 35, 42],
    'Jagung no. 41' => [4300, 107, 129],
    'Jagung no. 42' => [2900, 72, 87],
    'Jagung no. 43' => [8400, 210, 252],
    'Jagung no. 44' => [19000, 475, 570],
    'Jagung no. 45' => [2600, 65, 78],
    'Jagung no. 46' => [2400, 60, 72],
    'Jagung no. 47' => [18200, 455, 546],
    'Jagung no. 48' => [2200, 55, 66],
    'Jagung no. 49' => [9200, 230, 276],
    'Jagung no. 50' => [2600, 65, 78],
    'Jagung no. 51' => [6800, 170, 204],
    'Jagung no. 52' => [5600, 140, 168],
]);

test('estimasi padi sama dengan PDF RDKK 2026 (Urea 275, NPK 250 kg/ha)', function (int $luasM2, int $ureaPdf, int $npkPdf) {
    expect(EstimasiPupuk::hitungKebutuhanKg($luasM2, 275))->toBe($ureaPdf)
        ->and(EstimasiPupuk::hitungKebutuhanKg($luasM2, 250))->toBe($npkPdf);
})->with('rdkk_padi_2026');

test('estimasi jagung sama dengan PDF RDKK 2026 (Urea 250, NPK 300 kg/ha)', function (int $luasM2, int $ureaPdf, int $npkPdf) {
    expect(EstimasiPupuk::hitungKebutuhanKg($luasM2, 250))->toBe($ureaPdf)
        ->and(EstimasiPupuk::hitungKebutuhanKg($luasM2, 300))->toBe($npkPdf);
})->with('rdkk_jagung_2026');

test('pembulatan dilakukan sekali setelah agregasi, bukan per bidang', function () {
    $luasLahanA = 2500;
    $luasLahanB = 900;

    $sekaliSetelahAgregasi = EstimasiPupuk::hitungKebutuhanKg($luasLahanA + $luasLahanB, 275);
    $perBidang = EstimasiPupuk::hitungKebutuhanKg($luasLahanA, 275) + EstimasiPupuk::hitungKebutuhanKg($luasLahanB, 275);

    expect($sekaliSetelahAgregasi)->toBe(93)
        ->and($perBidang)->toBe(92);
});