<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Mengosongkan data konseling agar aplikasi tampak baru, lalu menyisakan 3 sesi contoh yang sudah tuntas.
 * MENGHAPUS PERMANEN: semua registrasi, laporan, dan audit log; slot 12 Des 2026; master data lama (jenis layanan, kategori keluhan).
 * Yang tetap: pengguna, 5 konselor DummySeeder::KONSELOR (konselor lain dihapus), slot jadwal lain.
 * Hasil: 3 mahasiswa berbeda (bukan akun demo login) + 2 sesi untuk tiap akun demo (Rizky, Ahmad),
 * semuanya dalam seminggu terakhir dan laporannya sudah disetujui.
 * Ditambah lewat LaporanMenungguSeeder: 4 laporan menunggu ditinjau (2 baru, 2 sudah direvisi) dan 2 draf konselor.
 * Jalankan: php artisan db:seed --class=DemoAwalSeeder
 */
class DemoAwalSeeder extends Seeder
{
    // [email konselor, NIM mahasiswa, mulai sesi, jenis layanan, kategori, urgensi, keluhan, observasi, rencana]
    public const SESI = [
        ['nurul.astria', '1202220058', '2026-12-07 09:00', 'Luring', 'Stres & Kecemasan', 'Sedang',
            'Mahasiswa merasa cemas dan sulit tidur menjelang ujian akhir semester; jantung berdebar setiap kali harus presentasi.',
            'Mahasiswa tampak tegang di awal sesi, lebih tenang setelah latihan pernapasan. Tidak ada tanda risiko menyakiti diri.',
            'Latihan relaksasi napas setiap malam, membuat jadwal belajar bertahap, dan sesi lanjutan dua minggu lagi.'],
        ['gelius.anto', '1202220211', '2026-12-08 11:00', 'Daring', 'Prokrastinasi', 'Rendah',
            'Mahasiswa sering menunda pengerjaan tugas besar sampai mendekati tenggat dan merasa bersalah setelahnya.',
            'Mahasiswa kooperatif dan mampu mengenali pemicu penundaan, terutama tugas yang terasa terlalu besar.',
            'Memecah tugas menjadi target harian, memakai teknik pomodoro, dan melapor kemajuan pada sesi berikutnya.'],
        ['nina.ratna', '1202220172', '2026-12-09 13:00', 'Luring', 'Masalah Keluarga', 'Sedang',
            'Mahasiswa mengalami konflik dengan orang tua terkait pilihan peminatan dan merasa kurang didukung.',
            'Mahasiswa terbuka bercerita, sempat menangis, dan berharap bisa berbicara dengan orang tua tanpa bertengkar.',
            'Menyusun poin pembicaraan untuk orang tua, latihan komunikasi asertif, dan sesi lanjutan bila diperlukan.'],
        // Akun demo login: Rizky Pratama
        ['rahmi.dahnan', '1202220137', '2026-12-08 09:00', 'Luring', 'Permasalahan dengan Orang Tua', 'Rendah',
            'Mahasiswa merasa orang tua terlalu sering menanyakan nilai dan rencana lulus sehingga ia enggan pulang ke rumah.',
            'Mahasiswa bercerita dengan tenang dan menyadari orang tuanya cemas, bukan sekadar menuntut.',
            'Membuat jadwal kabar rutin ke orang tua, menyampaikan rencana studi secara tertulis, dan evaluasi pada sesi berikutnya.'],
        ['magdalena.hanoum', '1202220137', '2026-12-09 11:00', 'Daring', 'Adaptasi Akademik-Sosial', 'Rendah',
            'Mahasiswa kesulitan menyesuaikan diri dengan kelompok proyek baru dan merasa jarang dilibatkan dalam diskusi.',
            'Mahasiswa aktif menjawab dan sudah mencoba menyapa anggota kelompok, tetapi ragu menyampaikan pendapat.',
            'Latihan menyampaikan pendapat singkat di rapat kelompok dan mencatat situasi yang membuat canggung untuk dibahas.'],
        // Akun demo login: Ahmad Fauzi
        ['gelius.anto', '1202220045', '2026-12-07 13:00', 'Luring', 'Permasalahan Belajar', 'Sedang',
            'Mahasiswa sulit memahami materi kalkulus dan nilai kuis terus turun meski sudah belajar berjam-jam.',
            'Cara belajar mahasiswa masih membaca ulang catatan tanpa latihan soal; motivasi masih baik.',
            'Belajar aktif dengan latihan soal bertahap, bergabung kelompok belajar, dan konsultasi ke asisten dosen.'],
        ['nurul.astria', '1202220045', '2026-12-09 13:00', 'Daring', 'Masalah Mood dan Emosi', 'Sedang',
            'Mahasiswa merasa mudah sedih dan kehilangan semangat sejak dua minggu terakhir tanpa tahu penyebabnya.',
            'Mahasiswa tampak lelah, kontak mata cukup, dan menyangkal pikiran menyakiti diri. Pola tidur terganggu.',
            'Mencatat suasana hati harian, menjaga jam tidur, aktivitas fisik ringan, dan sesi lanjutan satu minggu lagi.'],
    ];

    public function run(): void
    {
        $this->call(SlotDesemberSeeder::class);

        DB::transaction(function () {
            // 1. Kosongkan data konseling
            DB::table('audit_log')->delete();
            DB::table('laporan_konseling')->delete();
            DB::table('registrasi')->delete();
            DB::table('slot_jadwal')->update(['ditahan_oleh' => null, 'ditahan_sampai' => null]);
            DB::table('slot_jadwal')->whereDate('mulai', '2026-12-12')->delete();

            // 2. Hanya 5 konselor
            $email = array_map(fn ($k) => "$k[1]@telkomuniversity.ac.id", DummySeeder::KONSELOR);
            $lain = DB::table('konselor')->join('pengguna', 'pengguna.id', '=', 'konselor.pengguna_id')->whereNotIn('pengguna.email', $email)
                ->pluck('konselor.pengguna_id', 'konselor.id');
            DB::table('slot_jadwal')->whereIn('konselor_id', $lain->keys())->delete();
            DB::table('konselor')->whereIn('id', $lain->keys())->delete();
            DB::table('pengguna')->whereIn('id', $lain->values())->delete();

            // 3. Master data baru: jenis layanan Luring/Daring, kategori keluhan = spesialisasi konselor
            DB::table('konselor_kategori_keluhan')->delete();
            foreach (['jenis_layanan', 'kategori_keluhan'] as $tabel) {
                $nilai = MasterDataSeeder::VALUES[$tabel];
                DB::table($tabel)->whereNotIn('nama', $nilai)->delete();
                DB::table($tabel)->insertOrIgnore(array_map(fn ($nama) => ['nama' => $nama], $nilai));
                DB::table($tabel)->whereIn('nama', $nilai)->update(['aktif' => true]);
            }
            $kategori = DB::table('kategori_keluhan')->pluck('id', 'nama');
            foreach (DummySeeder::KONSELOR as [, $user, $tema]) {
                $kid = DB::table('konselor')->join('pengguna', 'pengguna.id', '=', 'konselor.pengguna_id')
                    ->where('pengguna.email', "$user@telkomuniversity.ac.id")->value('konselor.id');
                DB::table('konselor_kategori_keluhan')->insert(array_map(fn ($k) => ['konselor_id' => $kid, 'kategori_keluhan_id' => $kategori[$k]], array_keys($tema)));
            }

            // 4. Sesi tuntas: registrasi -> sesi -> laporan diajukan -> disetujui admin
            foreach (self::SESI as $sesi) {
                self::buatSesi($sesi, 'disetujui');
            }
        });

        $this->call(LaporanMenungguSeeder::class);
        $this->command?->info('Data demo awal siap: '.count(self::SESI).' sesi tuntas, '.DB::table('konselor')->count().' konselor.');
    }

    /**
     * Satu sesi lampau beserta laporannya. $tahap: 'draf' | 'disetujui' | 'diajukan' (belum ditinjau)
     * | 'revisi' (pernah dikembalikan dengan $catatan, sudah diperbaiki dan diajukan ulang).
     */
    public static function buatSesi(array $sesi, string $tahap, ?string $catatan = null): void
    {
        [$user, $nim, $mulai, $layanan, $kat, $urgensi, $keluhan, $observasi, $rencana] = $sesi;
        $id = fn ($tabel, $nama) => DB::table($tabel)->where('nama', $nama)->value('id');
        $admin = DB::table('pengguna')->where('email', 'admin.konseling@telkomuniversity.ac.id')->value('id');
        $mulai = Carbon::parse($mulai);
        $konselor = DB::table('konselor')->join('pengguna', 'pengguna.id', '=', 'konselor.pengguna_id')
            ->where('pengguna.email', "$user@telkomuniversity.ac.id")->first(['konselor.id', 'konselor.pengguna_id']);
        $mahasiswa = DB::table('pengguna')->where('nim', $nim)->value('id');
        // Slot konselor pertama pada hari itu mulai jam yang diminta (slot bisa bergeser bila slot 2 jam dilewati karena bentrok)
        $baris = DB::table('slot_jadwal')->where('konselor_id', $konselor->id)->where('aktif', true)
            ->where('mulai', '>=', $mulai)->where('mulai', '<', $mulai->copy()->endOfDay())->orderBy('mulai')->first(['id', 'mulai']);
        throw_unless($baris, \RuntimeException::class, "Tidak ada slot $user pada {$mulai->toDateString()}");
        [$slot, $mulai] = [$baris->id, Carbon::parse($baris->mulai)];

        $daftar = $mulai->copy()->subDays(3)->setTime(10, 15);
        $draf = $mulai->copy()->addHours(2);
        $ajukan = $mulai->copy()->addHours(3);
        $setuju = $mulai->copy()->addDay()->setTime(10, 30);
        $kembali = $mulai->copy()->addDay()->setTime(10, 0);
        $ajukanUlang = $mulai->copy()->addDay()->setTime(15, 0);
        $akhir = ['draf' => $draf, 'disetujui' => $setuju, 'diajukan' => $ajukan, 'revisi' => $ajukanUlang][$tahap];

        $reg = DB::table('registrasi')->insertGetId(['slot_jadwal_id' => $slot, 'mahasiswa_id' => $mahasiswa, 'jenis_layanan_id' => $id('jenis_layanan', $layanan),
            'status' => 'aktif', 'created_at' => $daftar, 'updated_at' => $daftar]);
        $lap = DB::table('laporan_konseling')->insertGetId([
            'registrasi_id' => $reg, 'jenis_layanan_id' => $id('jenis_layanan', $layanan), 'kategori_keluhan_id' => $id('kategori_keluhan', $kat),
            'tingkat_urgensi_id' => $id('tingkat_urgensi', $urgensi), 'status_laporan_id' => $id('status_laporan', ['draf' => 'Draf', 'disetujui' => 'Disetujui'][$tahap] ?? 'Diajukan'),
            'keluhan_utama' => $keluhan, 'hasil_observasi' => $observasi, 'rencana_tindak_lanjut' => $rencana,
            'tanggal_laporan' => $mulai->toDateString(), 'catatan_revisi' => $catatan,
            'disetujui_pada' => $tahap === 'disetujui' ? $setuju : null,
            'created_at' => $draf, 'updated_at' => $akhir,
        ]);
        $log = fn ($oleh, $aksi, $entitas, $eid, $dari, $ke, $waktu) => ['pengguna_id' => $oleh, 'aksi' => $aksi, 'entitas' => $entitas, 'entitas_id' => $eid,
            'status_sebelum' => $dari, 'status_sesudah' => $ke, 'dibuat_pada' => $waktu];
        $baris = [
            $log($mahasiswa, 'registrasi', 'registrasi', $reg, null, 'aktif', $daftar),
            $log($konselor->pengguna_id, 'buat_draf', 'laporan_konseling', $lap, null, 'Draf', $draf),
        ];
        if ($tahap !== 'draf') {
            $baris[] = $log($konselor->pengguna_id, 'ajukan_laporan', 'laporan_konseling', $lap, 'Draf', 'Diajukan', $ajukan);
        }
        if ($tahap === 'disetujui') {
            $baris[] = $log($admin, 'setujui_laporan', 'laporan_konseling', $lap, 'Diajukan', 'Disetujui', $setuju);
        } elseif ($tahap === 'revisi') {
            $baris[] = $log($admin, 'kembalikan_laporan', 'laporan_konseling', $lap, 'Diajukan', 'Revisi', $kembali);
            $baris[] = $log($konselor->pengguna_id, 'ajukan_laporan', 'laporan_konseling', $lap, 'Revisi', 'Diajukan', $ajukanUlang);
        }
        DB::table('audit_log')->insert($baris);
    }
}
