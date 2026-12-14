<?php

namespace Database\Seeders;

/**
 * Slot Januari 2027 dengan pola yang sama seperti SlotDesemberSeeder (kecuali libur Tahun Baru).
 * Jalankan: php artisan db:seed --class=SlotJanuariSeeder
 */
class SlotJanuariSeeder extends SlotDesemberSeeder
{
    public const LIBUR = ['2027-01-01'];

    public const BULAN = '2027-01';
}
