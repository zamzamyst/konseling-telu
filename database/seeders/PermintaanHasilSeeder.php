<?php

namespace Database\Seeders;

use App\Models\LaporanKonseling;
use App\Models\Registrasi;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Data contoh menu Permintaan Hasil: 2 permintaan dari sesi yang laporannya sudah dikirim.
 * Hanya menambah data; aman dijalankan ulang.
 * Jalankan: php artisan db:seed --class=PermintaanHasilSeeder
 */
class PermintaanHasilSeeder extends Seeder
{
    public const NIM = ['1202220045', '1202220058'];

    public function run(): void
    {
        $dibuat = 0;
        foreach (self::NIM as $nim) {
            $sesi = Registrasi::where('status', 'aktif')
                ->whereHas('mahasiswa', fn ($q) => $q->where('nim', $nim))
                ->whereIn('id', LaporanKonseling::sudahDikirim()->select('registrasi_id'))
                ->orderByDesc('id')->first();
            if ($sesi && $sesi->permintaanHasil()->firstOrCreate([], ['diajukan_pada' => now()])->wasRecentlyCreated) {
                DB::table('audit_log')->insert(['pengguna_id' => $sesi->mahasiswa_id, 'aksi' => 'minta_hasil', 'entitas' => 'registrasi', 'entitas_id' => $sesi->id, 'dibuat_pada' => now()]);
                $dibuat++;
            }
        }
        $this->command?->info("Permintaan hasil contoh ditambahkan: $dibuat.");
    }
}
