<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Menambah 4 laporan yang menunggu ditinjau admin (untuk UAT peninjauan, FR-07).
 * 2 baru diajukan, 2 pernah dikembalikan lalu sudah direvisi dan diajukan ulang.
 * Juga 2 laporan yang masih draf di konselor (tidak tampil di admin).
 * Hanya menambah data (tidak menghapus); sesi yang sudah ada dilewati, jadi aman dijalankan ulang.
 * Jalankan: php artisan db:seed --class=LaporanMenungguSeeder
 */
class LaporanMenungguSeeder extends Seeder
{
    // [konselor, NIM, mulai, layanan, kategori, urgensi, keluhan, observasi, rencana, tahap, catatan revisi]
    public const SESI = [
        ['nurul.astria', '1202220090', '2026-12-10 09:00', 'Luring', 'Stres & Kecemasan', 'Sedang',
            'Mahasiswa merasa tertekan karena tugas akhir tertunda dan takut tidak lulus tepat waktu.',
            'Mahasiswa bercerita dengan lancar, tampak lelah, dan mengaku sering begadang. Tidak ada tanda risiko menyakiti diri.',
            'Menyusun target mingguan tugas akhir bersama pembimbing, menjaga jam tidur, dan sesi lanjutan satu minggu lagi.',
            'diajukan', null],
        ['rahmi.dahnan', '1202220118', '2026-12-10 11:00', 'Daring', 'GPPH/ADHD', 'Rendah',
            'Mahasiswa sulit fokus saat kuliah daring dan sering lupa tenggat tugas.',
            'Mahasiswa mudah terdistraksi selama sesi, tetapi mampu menyebutkan strategi yang pernah berhasil.',
            'Memakai pengingat tenggat di ponsel, belajar dalam blok 25 menit, dan evaluasi pada sesi berikutnya.',
            'diajukan', null],
        ['magdalena.hanoum', '1202220058', '2026-12-08 13:00', 'Luring', 'Gangguan Kecemasan', 'Sedang',
            'Mahasiswa sering panik saat harus berbicara di depan kelas hingga tangan gemetar.',
            'Mahasiswa tampak cemas di awal sesi dan lebih tenang setelah latihan pernapasan.',
            'Latihan pernapasan sebelum presentasi, latihan bicara bertahap di kelompok kecil, dan sesi lanjutan pada 18 Desember 2026.',
            'revisi', 'Rencana tindak lanjut belum mencantumkan jadwal sesi lanjutan.'],
        ['nina.ratna', '1202220211', '2026-12-09 09:00', 'Daring', 'Penyesuaian Diri', 'Rendah',
            'Mahasiswa merasa belum cocok dengan lingkungan kos baru dan jarang berinteraksi dengan teman.',
            'Mahasiswa menjawab dengan singkat di awal sesi, lalu lebih terbuka. Di akhir sesi mahasiswa tampak lebih lega dan bersemangat.',
            'Ikut satu kegiatan UKM, menyapa teman kos minimal sekali sehari, dan evaluasi pada sesi berikutnya.',
            'revisi', 'Hasil observasi perlu dilengkapi dengan kondisi mahasiswa di akhir sesi.'],
        ['gelius.anto', '1202220172', '2026-12-10 09:00', 'Luring', 'Pengembangan Karier', 'Rendah',
            'Mahasiswa bingung memilih antara magang dan mengambil mata kuliah tambahan semester depan.',
            'Mahasiswa antusias, sudah punya gambaran minat, tetapi ragu dengan kemampuannya.',
            'Menyusun daftar kelebihan dan kekurangan tiap pilihan serta mencari informasi magang.',
            'draf', null],
        ['nina.ratna', '1202220211', '2026-12-10 13:00', 'Daring', 'Akademik & Pengembangan Karier', 'Sedang',
            'Mahasiswa khawatir nilai semester ini menurun dan memengaruhi rencana setelah lulus.',
            'Mahasiswa tampak gelisah, tetapi mampu menjelaskan mata kuliah yang dirasa paling berat.',
            'Membuat jadwal belajar mingguan dan berkonsultasi dengan dosen wali.',
            'draf', null],
    ];

    public function run(): void
    {
        DB::transaction(function () {
            foreach (self::SESI as $sesi) {
                [$user, $nim, $mulai] = $sesi;
                $ada = DB::table('registrasi')->join('slot_jadwal', 'slot_jadwal.id', '=', 'registrasi.slot_jadwal_id')
                    ->join('pengguna', 'pengguna.id', '=', 'registrasi.mahasiswa_id')
                    ->where('pengguna.nim', $nim)->whereDate('slot_jadwal.mulai', substr($mulai, 0, 10))->exists();
                if (! $ada) {
                    DemoAwalSeeder::buatSesi(array_slice($sesi, 0, 9), $sesi[9], $sesi[10]);
                }
            }
        });
        $this->command?->info('Laporan contoh: '.count(self::SESI).' (2 baru, 2 sudah direvisi, 2 draf).');
    }
}
