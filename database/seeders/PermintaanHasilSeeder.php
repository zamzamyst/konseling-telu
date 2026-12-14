<?php

namespace Database\Seeders;

use App\Models\LaporanKonseling;
use App\Models\Registrasi;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Data contoh menu Permintaan Hasil: 2 permintaan yang laporannya sudah dikirim (PDF bisa diunduh)
 * dan 1 yang laporannya masih draf (tombol PDF nonaktif). Hanya menambah data; aman dijalankan ulang.
 * Jalankan: php artisan db:seed --class=PermintaanHasilSeeder
 */
class PermintaanHasilSeeder extends Seeder
{
    // NIM => laporan sudah dikirim?
    public const CONTOH = ['1202220045' => true, '1202220058' => true, '1202220172' => false];

    public function run(): void
    {
        $dibuat = 0;
        foreach (self::CONTOH as $nim => $terkirim) {
            $sesi = Registrasi::where('status', 'aktif')
                ->whereHas('mahasiswa', fn ($q) => $q->where('nim', $nim))
                ->whereIn('id', LaporanKonseling::whereHas('statusLaporan', fn ($q) => $q->where('nama', $terkirim ? '!=' : '=', 'Draf'))->select('registrasi_id'))
                ->orderByDesc('id')->first();
            if ($sesi && $sesi->permintaanHasil()->firstOrCreate([], ['diajukan_pada' => now()])->wasRecentlyCreated) {
                DB::table('audit_log')->insert(['pengguna_id' => $sesi->mahasiswa_id, 'aksi' => 'minta_hasil', 'entitas' => 'registrasi', 'entitas_id' => $sesi->id, 'dibuat_pada' => now()]);
                $dibuat++;
            }
        }
        $this->command?->info("Permintaan hasil contoh ditambahkan: $dibuat.");
    }
}
