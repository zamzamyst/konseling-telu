<?php

namespace Database\Seeders;

use Carbon\CarbonImmutable as Date;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Data dummy sesuai Tabel IV.7 laporan: 300 mahasiswa, 5 konselor, 2 admin, 200 slot (140 terisi),
 * 152 registrasi (140 aktif, 12 dibatalkan), 89 laporan (54/19/7/9), 438 audit log.
 * Seed tetap (2026) agar hasilnya sama di setiap perangkat. Nama yang muncul di desain Figma ikut dibuat.
 */
class DummySeeder extends Seeder
{
    private const NOW = '2026-11-27 17:00:00'; // laporan hanya untuk sesi sebelum 27 Nov 2026

    // [nama, user email, spesialisasi => tema teks keluhan di SOAP]. Spesialisasi = kategori keluhan (MasterDataSeeder)
    public const KONSELOR = [
        ['Nurul Astria Putri, M.Psi., Psikolog', 'nurul.astria', ['Masalah Mood dan Emosi' => 'Emosional', 'Stres & Kecemasan' => 'Emosional', 'Hubungan Interpersonal & Keluarga' => 'Keluarga', 'Pengembangan Diri' => 'Karier']],
        ['Gelius Anto Judho, S.Psi., Psikolog', 'gelius.anto', ['Permasalahan Belajar' => 'Akademik', 'Prokrastinasi' => 'Akademik', 'Gangguan Kepribadian' => 'Emosional', 'Pengembangan Karier' => 'Karier']],
        ['Rahmi Dahnan, S.Psi., M.Pd., Psikolog', 'rahmi.dahnan', ['Permasalahan dengan Orang Tua' => 'Keluarga', 'GPPH/ADHD' => 'Akademik', 'Komunikasi Pranikah & Relasi Pasangan' => 'Relasi Sosial']],
        ['Magdalena Hanoum, M.Psi., Psikolog', 'magdalena.hanoum', ['Adaptasi Akademik-Sosial' => 'Relasi Sosial', 'Gangguan Kecemasan' => 'Emosional', 'Trauma Healing' => 'Emosional', 'Kekerasan Seksual' => 'Emosional']],
        ['Nina Ratna Maulina, M.Psi., Psikolog', 'nina.ratna', ['Akademik & Pengembangan Karier' => 'Akademik', 'Terapi Emosi (Kecemasan, Trauma, Depresi)' => 'Emosional', 'Masalah Keluarga' => 'Keluarga', 'Penyesuaian Diri' => 'Relasi Sosial']],
    ];

    private const MAHASISWA = [
        ['Rizky Pratama', '1202220137'], ['Ahmad Fauzi', '1202220045'], ['Nadia Putri', '1202220058'],
        ['Fajar Nugraha', '1202220211'], ['Putri Ayu', '1202220172'], ['Dimas Ardi', '1202220090'],
        ['Sinta Maharani', '1202220118'],
    ];

    private const SOAP = [
        'Akademik' => [
            'Mahasiswa kesulitan mengikuti perkuliahan dan khawatir nilainya turun semester ini.',
            'Mahasiswa merasa kurang termotivasi menyelesaikan tugas akhir semester dan sering menunda pekerjaan.',
            'Mahasiswa kesulitan membagi waktu antara kuliah, organisasi, dan pekerjaan paruh waktu.',
        ],
        'Keluarga' => [
            'Mahasiswa merasa tertekan karena konflik dengan orang tua mengenai pilihan studi.',
            'Mahasiswa khawatir dengan kondisi ekonomi keluarga yang memengaruhi fokus belajarnya.',
        ],
        'Relasi Sosial' => [
            'Mahasiswa merasa sulit beradaptasi dan belum memiliki teman dekat di lingkungan kampus.',
            'Mahasiswa mengalami konflik dengan teman satu kelompok tugas besar.',
        ],
        'Emosional' => [
            'Mahasiswa sering merasa cemas dan sulit tidur dalam dua minggu terakhir.',
            'Mahasiswa merasa mudah sedih dan kehilangan minat pada kegiatan yang biasa disukai.',
        ],
        'Karier' => [
            'Mahasiswa bingung menentukan arah karier dan topik magang yang sesuai minatnya.',
            'Mahasiswa merasa tidak percaya diri menghadapi seleksi magang.',
        ],
    ];

    private const OBSERVASI = [
        'Mahasiswa tampak lelah namun kooperatif dan terbuka terhadap saran.',
        'Mahasiswa tenang dan reflektif, mampu menjelaskan situasinya dengan runtut.',
        'Mahasiswa tampak gelisah di awal sesi, lebih tenang setelah bercerita.',
        null,
    ];

    private const RENCANA = [
        'Menyusun jadwal belajar mingguan bersama mahasiswa. Sesi lanjutan dalam dua minggu untuk evaluasi.',
        'Latihan relaksasi pernapasan sebelum tidur dan mencatat suasana hati harian. Sesi lanjutan satu minggu lagi.',
        'Membagi tugas besar menjadi target harian dan meninjau kemajuan pada sesi berikutnya.',
        'Mahasiswa diarahkan mengikuti kegiatan kelompok minat untuk memperluas relasi. Evaluasi dalam tiga minggu.',
    ];

    private const CATATAN_REVISI = [
        'Rencana tindak lanjut belum spesifik. Mohon tambahkan jadwal sesi lanjutan.',
        'Keluhan utama perlu dijelaskan lebih rinci.',
        'Kategori keluhan belum sesuai dengan isi laporan.',
    ];

    private $f;

    private array $log = [];

    public function run(): void
    {
        $this->f = fake('id_ID');
        $this->f->seed(2026);
        $now = Date::parse(self::NOW);
        $master = fn ($t) => DB::table($t)->pluck('id', 'nama')->all();
        [$layanan, $kategori, $urgensi, $status] = [$master('jenis_layanan'), $master('kategori_keluhan'), $master('tingkat_urgensi'), $master('status_laporan')];
        $ts = ['created_at' => '2026-10-01 08:00:00', 'updated_at' => '2026-10-01 08:00:00'];

        // Admin: satu-satunya peran dengan kata sandi (login lokal). Default "password" hanya untuk pengembangan.
        $password = Hash::make(env('SEED_ADMIN_PASSWORD', 'password'));
        $admins = [];
        foreach ([['Siti Rahmawati', 'admin.konseling'], ['Rudi Hartono', 'rudi.hartono']] as [$nama, $user]) {
            $admins[] = DB::table('pengguna')->insertGetId(['nama' => $nama, 'email' => "$user@telkomuniversity.ac.id", 'peran' => 'admin', 'password' => $password] + $ts);
        }

        $konselor = [];
        $spesialisasi = [];
        foreach (self::KONSELOR as [$nama, $user, $tema]) {
            $pid = DB::table('pengguna')->insertGetId(['nama' => $nama, 'email' => "$user@telkomuniversity.ac.id", 'peran' => 'konselor', 'sso_subject' => $this->f->uuid()] + $ts);
            $konselor[$pid] = DB::table('konselor')->insertGetId(['pengguna_id' => $pid] + $ts);
            $spesialisasi[$pid] = $tema;
            DB::table('konselor_kategori_keluhan')->insert(array_map(fn ($k) => ['konselor_id' => $konselor[$pid], 'kategori_keluhan_id' => $kategori[$k]], array_keys($tema)));
        }

        // Mahasiswa: 7 nama dari desain + 293 nama acak, NIM 10 digit unik
        $rows = self::MAHASISWA;
        $used = array_column($rows, 1);
        while (count($rows) < 300) {
            $nim = '1202'.$this->f->numerify('22####');
            if (in_array($nim, $used, true)) {
                continue;
            }
            $used[] = $nim;
            $rows[] = [$this->f->firstName().' '.$this->f->lastName(), $nim];
        }
        // Email memakai nama; nama kembar diberi angka urut agar tetap unik
        $pakai = [];
        foreach ($rows as &$r) {
            $alamat = preg_replace('/[^a-z]/', '', strtolower($r[0]));
            $ke = $pakai[$alamat] = ($pakai[$alamat] ?? 0) + 1;
            $r[2] = $alamat.($ke > 1 ? $ke : '').'@student.telkomuniversity.ac.id';
        }
        unset($r);
        DB::table('pengguna')->insert(array_map(fn ($r) => [
            'nama' => $r[0], 'email' => $r[2], 'peran' => 'mahasiswa', 'nim' => $r[1], 'sso_subject' => $this->f->uuid(),
        ] + $ts, $rows));
        $mahasiswa = DB::table('pengguna')->where('peran', 'mahasiswa')->pluck('id')->all();

        // Slot: 40 per konselor pada hari kerja 12 Okt – 18 Des 2026
        $days = [];
        for ($d = Date::parse('2026-10-12'); $d->lte(Date::parse('2026-12-18')); $d = $d->addDay()) {
            if ($d->isWeekday()) {
                $days[] = $d;
            }
        }
        $slots = [];
        foreach ($konselor as $kid) {
            $combos = [];
            foreach ($days as $d) {
                foreach ([8, 9, 10, 11, 13, 14, 15, 16] as $h) {
                    $combos[] = $d->setTime($h, 0);
                }
            }
            foreach ($this->f->randomElements($combos, 40) as $mulai) {
                $slots[] = ['konselor_id' => $kid, 'mulai' => $mulai, 'selesai' => $mulai->addHour()];
            }
        }
        usort($slots, fn ($a, $b) => $a['mulai'] <=> $b['mulai']);
        foreach ($slots as &$s) {
            $s['id'] = DB::table('slot_jadwal')->insertGetId([
                'konselor_id' => $s['konselor_id'], 'mulai' => $s['mulai'], 'selesai' => $s['selesai'], 'created_at' => '2026-10-05 08:00:00', 'updated_at' => '2026-10-05 08:00:00',
            ]);
        }
        unset($s);

        // Registrasi: 140 aktif (95 sesi lampau agar cukup untuk 89 laporan, 45 mendatang) + 12 dibatalkan di slot lain
        $past = array_values(array_filter($slots, fn ($s) => $s['mulai']->lt($now)));
        $future = array_values(array_filter($slots, fn ($s) => $s['mulai']->gte($now)));
        $pastPick = $this->f->randomElements($past, 95);
        $futurePick = $this->f->randomElements($future, 45);
        $taken = array_column([...$pastPick, ...$futurePick], 'id');
        $free = array_values(array_filter($slots, fn ($s) => ! in_array($s['id'], $taken, true)));

        $regs = [];
        $booked = []; // "mahasiswa_id|mulai" agar satu mahasiswa tidak punya dua sesi aktif di jam yang sama
        foreach ([...$pastPick, ...$futurePick] as $s) {
            do {
                $mid = $this->f->randomElement($mahasiswa);
            } while (isset($booked[$mid.'|'.$s['mulai']]));
            $booked[$mid.'|'.$s['mulai']] = true;
            $regs[] = $this->registrasi($s, $mid, $layanan, $now);
        }
        $cancelled = [];
        foreach ($this->f->randomElements($free, 12) as $s) {
            $cancelled[] = $this->registrasi($s, $this->f->randomElement($mahasiswa), $layanan, $now, batal: true);
        }

        // Laporan: 89 sesi lampau. Yang paling lama sudah disetujui; sisanya acak Diajukan/Revisi/Draf
        $pastRegs = array_values(array_filter($regs, fn ($r) => $r['mulai']->lt($now->startOfDay())));
        usort($pastRegs, fn ($a, $b) => $a['mulai'] <=> $b['mulai']);
        $pastRegs = array_slice($pastRegs, -89);
        $states = [...array_fill(0, 54, 'Disetujui'), ...$this->f->shuffle([...array_fill(0, 19, 'Diajukan'), ...array_fill(0, 7, 'Revisi'), ...array_fill(0, 9, 'Draf')])];
        $approved = [];
        $submitted = [];
        foreach ($pastRegs as $i => $r) {
            $state = $states[$i];
            // Kategori laporan = salah satu spesialisasi konselor sesi itu; teks keluhan dari tema SOAP-nya
            $kat = $this->f->randomElement(array_keys($spesialisasi[$r['konselor_pengguna_id']]));
            $tema = $spesialisasi[$r['konselor_pengguna_id']][$kat];
            $tgl = $r['mulai']->startOfDay();
            $draf = $r['mulai']->addHours(2);
            $ajukan = $draf->addMinutes(35);
            $tinjau = $ajukan->addDays($this->f->numberBetween(1, 2))->setTime(10, $this->f->numberBetween(0, 59));
            $lid = DB::table('laporan_konseling')->insertGetId([
                'registrasi_id' => $r['id'], 'jenis_layanan_id' => $r['jenis_layanan_id'], 'kategori_keluhan_id' => $kategori[$kat],
                'tingkat_urgensi_id' => $urgensi[$this->f->randomElement(['Rendah', 'Rendah', 'Rendah', 'Sedang', 'Sedang', 'Tinggi'])],
                'status_laporan_id' => $status[$state], 'keluhan_utama' => $this->f->randomElement(self::SOAP[$tema]),
                'hasil_observasi' => $this->f->randomElement(self::OBSERVASI), 'rencana_tindak_lanjut' => $this->f->randomElement(self::RENCANA),
                'tanggal_laporan' => $tgl->toDateString(), // DQ-02: tidak lebih awal dari tanggal sesi
                'catatan_revisi' => $state === 'Revisi' ? $this->f->randomElement(self::CATATAN_REVISI) : null,
                'disetujui_pada' => $state === 'Disetujui' ? $tinjau : null,
                'created_at' => $draf, 'updated_at' => $state === 'Draf' ? $draf : ($state === 'Diajukan' ? $ajukan : $tinjau),
            ]);
            $k = $r['konselor_pengguna_id'];
            $this->audit($k, 'buat_draf', 'laporan_konseling', $lid, null, 'Draf', $draf);
            if ($state !== 'Draf') {
                $this->audit($k, 'ajukan_laporan', 'laporan_konseling', $lid, 'Draf', 'Diajukan', $ajukan);
            }
            if ($state === 'Revisi') {
                $this->audit($this->f->randomElement($admins), 'kembalikan_laporan', 'laporan_konseling', $lid, 'Diajukan', 'Revisi', $tinjau);
            }
            if ($state === 'Disetujui') {
                $this->audit($this->f->randomElement($admins), 'setujui_laporan', 'laporan_konseling', $lid, 'Diajukan', 'Disetujui', $tinjau);
                $approved[] = [$lid, $r['mahasiswa_id'], $tinjau];
            }
            if ($state === 'Diajukan') {
                $submitted[] = $r;
            }
        }

        // Akun demo Rizky Pratama mendapat satu data di setiap keadaan: sesi mendatang, hasil disetujui, laporan menunggu, sesi dibatalkan
        $rizky = DB::table('pengguna')->where('nim', '1202220137')->value('id');
        $taken = collect($regs)->where('mahasiswa_id', $rizky)->map(fn ($r) => (string) $r['mulai'])->all();
        $pick = function (iterable $candidates) use (&$taken) { // ambil kandidat pertama yang tidak bentrok dengan sesi Rizky lain
            foreach ($candidates as $r) {
                if (! in_array((string) $r['mulai'], $taken, true)) {
                    $taken[] = (string) $r['mulai'];

                    return $r;
                }
            }
        };
        $byReg = collect($regs)->keyBy('id');
        $approvedIdx = collect($approved)->keys()->reverse()->first(fn ($i) => ! in_array((string) $byReg[DB::table('laporan_konseling')->where('id', $approved[$i][0])->value('registrasi_id')]['mulai'], $taken, true));
        $approvedReg = $byReg[DB::table('laporan_konseling')->where('id', $approved[$approvedIdx][0])->value('registrasi_id')];
        $taken[] = (string) $approvedReg['mulai'];
        [$approved[$approvedIdx], $approved[array_key_last($approved)]] = [$approved[array_key_last($approved)], $approved[$approvedIdx]];
        $approved[array_key_last($approved)][1] = $rizky;
        $upcoming = $pick(collect($regs)->filter(fn ($r) => $r['mulai']->gte(Date::parse('2026-12-03')))->sortBy('mulai'));
        $submittedReg = $pick($submitted);
        foreach ([$upcoming['id'], $approvedReg['id'], $submittedReg['id'], $cancelled[0]['id']] as $regId) {
            DB::table('registrasi')->where('id', $regId)->update(['mahasiswa_id' => $rizky]);
            foreach ($this->log as &$entry) {
                if ($entry['entitas'] === 'registrasi' && $entry['entitas_id'] === $regId) {
                    $entry['pengguna_id'] = $rizky;
                }
            }
            unset($entry);
        }
        // 44 mahasiswa sudah mengunduh PDF hasilnya (Rizky termasuk)
        $downloads = [end($approved), ...$this->f->randomElements(array_slice($approved, 0, -1), 43)];
        foreach ($downloads as [$lid, $mid, $tinjau]) {
            $this->audit($mid, 'unduh_pdf', 'laporan_konseling', $lid, null, null, $tinjau->addHours($this->f->numberBetween(2, 30)));
        }

        usort($this->log, fn ($a, $b) => $a['dibuat_pada'] <=> $b['dibuat_pada']);
        foreach (array_chunk($this->log, 200) as $chunk) {
            DB::table('audit_log')->insert($chunk);
        }
    }

    private function registrasi(array $slot, int $mahasiswa, array $layanan, Date $now, bool $batal = false): array
    {
        $daftar = Date::parse(max($slot['mulai']->subDays($this->f->numberBetween(2, 10))->setTime(9, $this->f->numberBetween(0, 59)), Date::parse('2026-10-05 09:00')));
        $daftar = $daftar->gt($now) ? $now->subDays(1) : $daftar;
        $dibatalkan = $batal ? $daftar->addDay() : null; // sebelum batas 12 jam
        $row = [
            'slot_jadwal_id' => $slot['id'], 'mahasiswa_id' => $mahasiswa, 'jenis_layanan_id' => $this->f->randomElement($layanan),
            'status' => $batal ? 'dibatalkan' : 'aktif', 'dibatalkan_pada' => $dibatalkan, 'created_at' => $daftar, 'updated_at' => $dibatalkan ?? $daftar,
        ];
        $id = DB::table('registrasi')->insertGetId($row);
        $this->audit($mahasiswa, 'registrasi', 'registrasi', $id, null, 'aktif', $daftar);
        if ($batal) {
            $this->audit($mahasiswa, 'pembatalan', 'registrasi', $id, 'aktif', 'dibatalkan', $dibatalkan);
        }

        return $row + ['id' => $id, 'mulai' => $slot['mulai'], 'konselor_pengguna_id' => DB::table('konselor')->where('id', $slot['konselor_id'])->value('pengguna_id')];
    }

    private function audit(int $pelaku, string $aksi, string $entitas, int $id, ?string $sebelum, ?string $sesudah, Date $waktu): void
    {
        $this->log[] = ['pengguna_id' => $pelaku, 'aksi' => $aksi, 'entitas' => $entitas, 'entitas_id' => $id,
            'status_sebelum' => $sebelum, 'status_sesudah' => $sesudah, 'dibuat_pada' => $waktu];
    }
}
