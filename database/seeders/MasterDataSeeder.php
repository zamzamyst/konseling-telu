<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

// Nilai awal master data. Jenis layanan = cara sesi berlangsung; kategori keluhan = spesialisasi konselor (DummySeeder::KONSELOR)
class MasterDataSeeder extends Seeder
{
    public const VALUES = [
        'jenis_layanan' => ['Luring', 'Daring'],
        'kategori_keluhan' => [
            'Masalah Mood dan Emosi', 'Stres & Kecemasan', 'Hubungan Interpersonal & Keluarga', 'Pengembangan Diri',
            'Permasalahan Belajar', 'Prokrastinasi', 'Gangguan Kepribadian', 'Pengembangan Karier',
            'Permasalahan dengan Orang Tua', 'GPPH/ADHD', 'Komunikasi Pranikah & Relasi Pasangan',
            'Adaptasi Akademik-Sosial', 'Gangguan Kecemasan', 'Trauma Healing', 'Kekerasan Seksual',
            'Akademik & Pengembangan Karier', 'Terapi Emosi (Kecemasan, Trauma, Depresi)', 'Masalah Keluarga', 'Penyesuaian Diri',
        ],
        'tingkat_urgensi' => ['Rendah', 'Sedang', 'Tinggi'],
        'status_laporan' => ['Draf', 'Diajukan', 'Revisi', 'Disetujui'],
    ];

    public function run(): void
    {
        foreach (self::VALUES as $table => $values) {
            DB::table($table)->insert(array_map(fn ($nama) => ['nama' => $nama], $values));
        }
    }
}
