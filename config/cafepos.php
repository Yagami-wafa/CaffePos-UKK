<?php

return [
    /*
    | Gambar QRIS statis milik kafe (NMID). QRIS statis memang tidak memuat
    | nominal — pelanggan mengetik jumlah tagihan setelah scan — jadi satu
    | gambar berlaku untuk semua pesanan. Ganti berkas di public/img/ atau
    | set CAFEPOS_QRIS_IMAGE ke URL gambar QRIS bank/e-wallet kafe.
    */
    'qris_image' => env('CAFEPOS_QRIS_IMAGE', '/img/qris-sample.svg'),
];
