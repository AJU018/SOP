<?php
// ============================================================
// Peraturan masa outing — ubah di sini sahaja
// ============================================================

define('OUTING_RULES', [

    // MINGGU BALIK — mesti balik hari Ahad sebelum 19:00
    'BALIK' => [
        'balik_hari'    => 0,          // 0 = Ahad (date('w'))
        'balik_sebelum' => '19:00:00', // mesti balik sebelum jam ini
    ],

    // MINGGU OUTING — mesti balik sebelum 19:00 (hari sama)
    'OUTING' => [
        'balik_sebelum' => '19:00:00',
    ],
]);
