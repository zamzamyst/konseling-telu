<?php

namespace Database\Seeders;

use App\Models\Konselor;
use App\Models\SlotJadwal;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Slot tambahan Desember 2026: tiap konselor aktif, tiap hari kerja (Senin–Jumat, kecuali libur Natal 25 Des),
 * 4 slot 2 jam mulai 09.00, 11.00, 13.00, 15.00.
 * Terpisah dari DummySeeder agar data Tabel IV.7 tetap. Aman dijalankan ulang: slot yang bentrok dengan slot
 * konselor yang sudah ada dilewati, sama seperti aturan bentrok di Kelola Jadwal.
 * Jalankan: php artisan db:seed --class=SlotDesemberSeeder
 */
class SlotDesemberSeeder extends Seeder
{
    public const JAM_MULAI = [9, 11, 13, 15];

    public const LIBUR = ['2026-12-25'];

    public const BULAN = '2026-12';

    public function run(): void
    {
        $dibuat = $dilewati = 0;
        foreach (Konselor::where('aktif', true)->pluck('id') as $konselorId) {
            for ($d = Carbon::parse(static::BULAN.'-01'); $d->format('Y-m') === static::BULAN; $d->addDay()) {
                if (! $d->isWeekday() || in_array($d->toDateString(), static::LIBUR, true)) {
                    continue;
                }
                foreach (self::JAM_MULAI as $jam) {
                    $mulai = $d->copy()->setTime($jam, 0);
                    $selesai = $mulai->copy()->addHours(2);
                    $bentrok = SlotJadwal::where('konselor_id', $konselorId)
                        ->where('mulai', '<', $selesai)->where('selesai', '>', $mulai)->exists();
                    if ($bentrok) {
                        $dilewati++;

                        continue;
                    }
                    SlotJadwal::create(['konselor_id' => $konselorId, 'mulai' => $mulai, 'selesai' => $selesai]);
                    $dibuat++;
                }
            }
        }
        $this->command?->info("Slot ".static::BULAN.": $dibuat dibuat, $dilewati dilewati karena bentrok.");
    }
}
