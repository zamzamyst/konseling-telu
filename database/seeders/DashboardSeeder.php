<?php

namespace Database\Seeders;

use App\Models\Registrasi;
use App\Models\SlotJadwal;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Sesi lampau Juni–November 2026 dengan laporan terkirim, agar grafik dashboard (tren per bulan,
 * kategori keluhan, hari paling diminati) punya pola yang terbaca. Memakai mahasiswa acak, bukan akun demo.
 * Hanya menambah data; dilewati bila sudah pernah dijalankan (ada slot Juni–September 2026).
 */
class DashboardSeeder extends Seeder
{
    // Jumlah sesi per bulan: sepi saat libur semester, naik menjelang UTS (Oktober)
    private const PER_BULAN = ['2026-06' => 7, '2026-07' => 5, '2026-08' => 12, '2026-09' => 18, '2026-10' => 26, '2026-11' => 21];

    // Bobot hari Senin..Jumat: Rabu paling ramai, Jumat paling sepi
    private const BOBOT_HARI = [1 => 3, 2 => 4, 3 => 5, 4 => 3, 5 => 1];

    // Bobot kategori: stres/kecemasan dan masalah belajar paling sering, kategori jarang tetap muncul
    private const BOBOT_KATEGORI = [
        'Stres & Kecemasan' => 9, 'Permasalahan Belajar' => 8, 'Prokrastinasi' => 6, 'Adaptasi Akademik-Sosial' => 5,
        'Masalah Mood dan Emosi' => 4, 'Akademik & Pengembangan Karier' => 4, 'Permasalahan dengan Orang Tua' => 3,
        'Pengembangan Karier' => 3, 'Gangguan Kecemasan' => 3, 'Penyesuaian Diri' => 2, 'Masalah Keluarga' => 2,
        'Hubungan Interpersonal & Keluarga' => 2, 'Pengembangan Diri' => 1, 'Terapi Emosi (Kecemasan, Trauma, Depresi)' => 1,
    ];

    private const KELUHAN = [
        'Akademik' => ['Mahasiswa kesulitan mengikuti perkuliahan dan khawatir nilainya turun semester ini.', 'Mahasiswa sering menunda tugas besar hingga mendekati tenggat.', 'Mahasiswa kesulitan membagi waktu antara kuliah, organisasi, dan pekerjaan paruh waktu.'],
        'Keluarga' => ['Mahasiswa merasa tertekan karena perbedaan pendapat dengan orang tua mengenai pilihan studi.', 'Mahasiswa khawatir dengan kondisi keluarga yang memengaruhi fokus belajarnya.'],
        'Relasi Sosial' => ['Mahasiswa merasa sulit beradaptasi dan belum memiliki teman dekat di kampus.', 'Mahasiswa mengalami konflik dengan teman satu kelompok tugas besar.'],
        'Emosional' => ['Mahasiswa sering merasa cemas dan sulit tidur dalam dua minggu terakhir.', 'Mahasiswa merasa mudah sedih dan kehilangan minat pada kegiatan yang biasa disukai.', 'Mahasiswa merasa tegang menjelang ujian hingga sulit berkonsentrasi.'],
        'Karier' => ['Mahasiswa bingung menentukan arah karier dan tempat magang yang sesuai minatnya.', 'Mahasiswa merasa tidak percaya diri menghadapi seleksi magang.'],
    ];

    private const OBSERVASI = [
        'Mahasiswa tampak lelah namun kooperatif dan terbuka terhadap saran.',
        'Mahasiswa tenang dan mampu menjelaskan situasinya dengan runtut.',
        'Mahasiswa tampak gelisah di awal sesi, lebih tenang setelah bercerita.',
    ];

    private const RENCANA = [
        'Menyusun jadwal belajar mingguan dan evaluasi pada sesi berikutnya.',
        'Latihan relaksasi pernapasan dan mencatat suasana hati harian.',
        'Membagi tugas besar menjadi target harian dan meninjau kemajuannya.',
        'Mencoba memulai percakapan dengan satu teman baru setiap minggu.',
    ];

    public function run(): void
    {
        if (SlotJadwal::whereBetween('mulai', ['2026-06-01', '2026-09-30 23:59:59'])->exists()) {
            $this->command?->warn('DashboardSeeder dilewati: data Juni–September 2026 sudah ada.');

            return;
        }
        mt_srand(2026);

        // Pasangan konselor-kategori dari spesialisasi konselor
        $pasangan = [];
        foreach (DummySeeder::KONSELOR as [, $user, $tema]) {
            foreach ($tema as $kategori => $kelompok) {
                if (isset(self::BOBOT_KATEGORI[$kategori])) {
                    $pasangan[] = [$user, $kategori, $kelompok, self::BOBOT_KATEGORI[$kategori]];
                }
            }
        }
        $konselorId = DB::table('konselor')->join('pengguna', 'pengguna.id', '=', 'konselor.pengguna_id')
            ->pluck('konselor.id', 'pengguna.email')->mapWithKeys(fn ($id, $email) => [strstr($email, '@', true) => $id]);
        $demo = ['1202220137', '1202220045', '1202220058', '1202220211', '1202220172', '1202220090', '1202220118'];
        $mahasiswa = DB::table('pengguna')->where('peran', 'mahasiswa')->whereNotIn('nim', $demo)->pluck('id', 'nim')->all();

        $dibuat = 0;
        DB::transaction(function () use ($pasangan, $konselorId, $mahasiswa, &$dibuat) {
            foreach (self::PER_BULAN as $bulan => $jumlah) {
                $hari = $this->hariKerja($bulan);
                for ($n = 0, $coba = 0; $n < $jumlah && $coba < $jumlah * 20; $coba++) {
                    [$user, $kategori, $kelompok] = $this->pilih($pasangan, 3);
                    $tanggal = $this->pilih($hari, null, fn ($d) => self::BOBOT_HARI[$d->isoWeekday()]);
                    $mulai = $tanggal->copy()->setTime([8, 10, 13, 15][mt_rand(0, 3)], 0);
                    $kid = $konselorId[$user];

                    // Pakai slot kosong yang sudah ada di hari itu; bila konselor belum punya slot hari itu, buat slot 2 jam
                    $slotHari = SlotJadwal::where('konselor_id', $kid)->whereDate('mulai', $tanggal)->orderBy('mulai')->get();
                    if ($slotHari->isEmpty()) {
                        $slot = SlotJadwal::create(['konselor_id' => $kid, 'mulai' => $mulai, 'selesai' => $mulai->copy()->addHours(2)]);
                    } else {
                        $slot = $slotHari->first(fn ($s) => $s->aktif && ! Registrasi::where('slot_jadwal_id', $s->id)->where('status', 'aktif')->exists());
                        if (! $slot) {
                            continue;
                        }
                    }

                    // Satu sesi per minggu per mahasiswa
                    $nim = array_rand($mahasiswa);
                    if (Registrasi::diMinggu($mahasiswa[$nim], $slot->mulai)) {
                        continue;
                    }

                    $urgensi = ['Rendah', 'Rendah', 'Rendah', 'Sedang', 'Sedang', 'Tinggi'][mt_rand(0, 5)];
                    $keluhan = self::KELUHAN[$kelompok][mt_rand(0, count(self::KELUHAN[$kelompok]) - 1)];
                    DemoAwalSeeder::buatSesi([$user, $nim, $slot->mulai->format('Y-m-d H:i'), mt_rand(0, 1) ? 'Daring' : 'Luring', $kategori, $urgensi,
                        $keluhan, self::OBSERVASI[mt_rand(0, 2)], self::RENCANA[mt_rand(0, 3)]], 'diajukan');
                    $n++;
                    $dibuat++;
                }
            }
        });
        $this->command?->info("DashboardSeeder: {$dibuat} sesi lampau Juni–November 2026 ditambahkan.");
    }

    /** @return list<Carbon> */
    private function hariKerja(string $bulan): array
    {
        $hari = [];
        for ($d = Carbon::parse("$bulan-01"); $d->format('Y-m') === $bulan; $d->addDay()) {
            if ($d->isWeekday()) {
                $hari[] = $d->copy();
            }
        }

        return $hari;
    }

    // Pilih acak berbobot; bobot dari indeks $kolom atau dari $fn
    private function pilih(array $daftar, ?int $kolom, ?callable $fn = null): mixed
    {
        $bobot = array_map(fn ($x) => $fn ? $fn($x) : $x[$kolom], $daftar);
        $r = mt_rand(1, array_sum($bobot));
        foreach ($daftar as $i => $x) {
            if (($r -= $bobot[$i]) <= 0) {
                return $x;
            }
        }

        return end($daftar);
    }
}
