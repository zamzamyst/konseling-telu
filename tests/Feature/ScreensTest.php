<?php

namespace Tests\Feature;

use App\Models\LaporanKonseling;
use App\Models\Registrasi;
use App\Models\SlotJadwal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

// Halaman terhubung ke basis data hasil DummySeeder; waktu dibekukan agar data relatif terhadap "sekarang" stabil
class ScreensTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-01 09:00:00');
    }

    private function mahasiswa(): User { return User::where('nim', '1202220137')->first(); }
    private function konselor(): User { return User::where('email', 'nurul.astria@telkomuniversity.ac.id')->first(); }
    private function admin(): User { return User::where('email', 'admin.konseling@telkomuniversity.ac.id')->first(); }

    private function slotBebas(int $jumlah = 1)
    {
        $uji = [$this->mahasiswa()->id, User::where('peran', 'mahasiswa')->where('id', '!=', $this->mahasiswa()->id)->first()->id];
        $slots = SlotJadwal::where('aktif', true)->where('mulai', '>', now()->addDay())->doesntHave('registrasiAktif')->orderBy('mulai')->get()
            ->filter(fn ($s) => ! Registrasi::diMinggu($uji[0], $s->mulai) && ! Registrasi::diMinggu($uji[1], $s->mulai))->values();

        return $jumlah === 1 ? $slots->first() : $slots->take($jumlah);
    }

    public function test_every_screen_renders_for_its_role(): void
    {
        $rizky = $this->mahasiswa();
        foreach (['/mahasiswa', '/mahasiswa/registrasi', '/mahasiswa/riwayat'] as $url) {
            $this->actingAs($rizky)->get($url)->assertOk()->assertSee('Rizky Pratama');
        }

        $dewi = $this->konselor();
        $laporan = LaporanKonseling::whereHas('registrasi.slot', fn ($q) => $q->where('konselor_id', $dewi->konselor->id))->first();
        foreach (['/konselor', '/konselor/riwayat', "/konselor/laporan/{$laporan->registrasi_id}/lihat"] as $url) {
            $this->actingAs($dewi)->get($url)->assertOk()->assertSee('Nurul Astria Putri');
        }

        $diajukan = LaporanKonseling::berstatus('Diajukan')->first();
        $minta = \App\Models\PermintaanHasil::create(['registrasi_id' => $diajukan->registrasi_id, 'diajukan_pada' => now()]);
        foreach (['/admin/dashboard', '/admin/analisis', '/admin/laporan', '/admin/laporan?urut=sesi_lama&dari=2026-01-01', "/admin/laporan/{$diajukan->id}", '/admin/permintaan', "/admin/permintaan/{$minta->id}", '/admin/slot', '/admin/konselor',
            '/admin/master-data', '/admin/master-data?tabel=status_laporan', '/admin/audit-log', '/admin/audit-log?aksi=setujui_laporan&peran=admin'] as $url) {
            $this->actingAs($this->admin())->get($url)->assertOk()->assertSee('Siti Rahmawati');
        }
    }

    public function test_dashboard_is_admin_only_and_shows_aggregates_only(): void
    {
        $this->get('/admin/dashboard')->assertRedirect('/admin/masuk');
        $this->actingAs($this->mahasiswa())->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($this->konselor())->get('/admin/analisis')->assertForbidden();

        foreach (['', '?rentang=3', '?rentang=12', '?rentang=semua', '?rentang=x'] as $q) {
            $res = $this->actingAs($this->admin())->get('/admin/dashboard'.$q)->assertOk();
            // Tidak ada identitas mahasiswa di halaman agregat
            foreach (User::where('peran', 'mahasiswa')->pluck('nim') as $nim) {
                $res->assertDontSee($nim);
            }
        }
        $this->actingAs($this->admin())->get('/admin/dashboard?rentang=semua')->assertSee('Sesi terlaksana')->assertSee('Kategori keluhan')->assertSee('Hari paling diminati');
    }

    public function test_dashboard_numbers_match_the_database(): void
    {
        [$dari, $sampai] = \App\Support\Statistik::batas('semua');
        $s = \App\Support\Statistik::hitung($dari, $sampai);
        $laporan = LaporanKonseling::whereHas('registrasi.slot', fn ($q) => $q->where('mulai', '>=', $dari)->where('mulai', '<', $sampai))->count();

        $this->assertSame($laporan, array_sum($s['kategori']));
        $this->assertSame($s['terlaksana'], array_sum($s['sesi']));
        $this->assertSame(['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'], array_keys($s['hari']));
        $aktif = \App\Models\Registrasi::where('status', 'aktif')->whereHas('slot', fn ($q) => $q->where('mulai', '>=', $dari)->where('mulai', '<', $sampai))->count();
        $this->assertSame($aktif, array_sum($s['hari']));
        $this->assertCount(count($s['bulan']), $s['sesi']);
    }

    public function test_looker_page_embeds_only_google_urls(): void
    {
        $id = '5cd13a82-6b48-4d3d-ab02-b1c6959da706';
        config(['services.looker.url' => '']);
        $this->actingAs($this->admin())->get('/admin/analisis')->assertOk()->assertSee('belum disambungkan')->assertDontSee('<iframe', false);

        // Kode iframe dari Looker Studio (dengan titik dua salah ketik pada host) dirapikan menjadi URL embed bersih
        config(['services.looker.url' => '<iframe width="600" src="https://datastudio.google.com:/embed/reporting/'.$id.'/page/IGKFG" frameborder="0"></iframe>']);
        $this->actingAs($this->admin())->get('/admin/analisis')->assertOk()
            ->assertSee('src="https://lookerstudio.google.com/embed/reporting/'.$id.'/page/IGKFG"', false)
            ->assertSee('href="https://lookerstudio.google.com/reporting/'.$id.'/page/IGKFG"', false);

        foreach (['https://evil.example/embed/reporting/'.$id.'/page/IGKFG', 'https://lookerstudio.google.com.evil.example/embed/reporting/'.$id.'/page/x', 'javascript:alert(1)'] as $jahat) {
            config(['services.looker.url' => $jahat]);
            $this->assertNull(\App\Support\Looker::urlEmbed(), $jahat);
        }
    }

    public function test_december_slots_cover_every_workday_without_overlap(): void
    {
        $this->seed(\Database\Seeders\SlotDesemberSeeder::class);
        $jumlah = SlotJadwal::count();
        $this->seed(\Database\Seeders\SlotDesemberSeeder::class);
        $this->assertSame($jumlah, SlotJadwal::count(), 'dijalankan ulang tidak menambah slot');

        $dewi = $this->konselor()->konselor->id;
        $hariKerja = collect(\Carbon\CarbonPeriod::create('2026-12-01', '2026-12-31'))->filter(fn ($d) => $d->isWeekday() && $d->toDateString() !== '2026-12-25');
        foreach ($hariKerja as $d) {
            $slots = SlotJadwal::where('konselor_id', $dewi)->whereDate('mulai', $d)->orderBy('mulai')->get();
            // Tiap jam 09–17 tertutup slot (baru 2 jam atau slot lama yang bentrok)
            foreach (\Database\Seeders\SlotDesemberSeeder::JAM_MULAI as $jam) {
                $this->assertTrue($slots->contains(fn ($s) => $s->mulai->hour < $jam + 2 && $s->selesai->hour > $jam), $d->toDateString()." $jam");
            }
            // Tidak ada slot yang saling tumpang tindih
            $slots->sliding(2)->each(fn ($p) => $this->assertTrue($p->first()->selesai->lte($p->last()->mulai), $d->toDateString()));
        }
        $this->assertFalse(SlotJadwal::whereDate('mulai', '2026-12-25')->exists(), 'libur Natal tidak diberi slot');
    }

    public function test_student_requests_result_and_only_admin_downloads_the_pdf(): void
    {
        $laporan = LaporanKonseling::sudahDikirim()->whereHas('registrasi', fn ($q) => $q->where('mahasiswa_id', $this->mahasiswa()->id))->first();
        $reg = $laporan->registrasi;

        // Riwayat mahasiswa: hanya data registrasi, tanpa isi laporan, dengan tombol minta hasil
        $this->actingAs($this->mahasiswa())->get('/mahasiswa/riwayat?status=selesai')->assertOk()
            ->assertSee(route('mahasiswa.minta', $reg), false)->assertDontSee($laporan->keluhan_utama)->assertDontSee('Unduh PDF');
        $this->get("/mahasiswa/hasil/{$laporan->id}")->assertNotFound();
        $this->get("/admin/laporan/{$laporan->id}/pdf")->assertForbidden();

        // Sekali saja per sesi
        $this->post("/mahasiswa/riwayat/{$reg->id}/minta-hasil")->assertSessionHas('status');
        $this->post("/mahasiswa/riwayat/{$reg->id}/minta-hasil")->assertSessionHas('status');
        $this->assertSame(1, \App\Models\PermintaanHasil::count());
        $this->assertSame(1, \App\Models\AuditLog::where('aksi', 'minta_hasil')->count());
        $this->get('/mahasiswa/riwayat?status=selesai')->assertSee('Permintaan terkirim');

        // Laporan belum dikirim: tidak bisa diminta dan tidak tampil di admin
        $laporan->update(['status_laporan_id' => \App\Models\StatusLaporan::where('nama', 'Draf')->value('id')]);
        $this->get('/mahasiswa/riwayat?status=selesai')->assertSee('Hasil sedang diproses')->assertDontSee(route('mahasiswa.minta', $reg), false);
        $this->post("/mahasiswa/riwayat/{$reg->id}/minta-hasil")->assertForbidden();
        $minta = \App\Models\PermintaanHasil::first();
        $this->actingAs($this->admin())->get('/admin/permintaan')->assertDontSee(route('admin.permintaan.lihat', $minta), false);
        $this->get("/admin/permintaan/{$minta->id}")->assertNotFound();
        $laporan->update(['status_laporan_id' => \App\Models\StatusLaporan::where('nama', 'Diajukan')->value('id')]);
        $this->actingAs($this->mahasiswa());

        // Milik orang lain atau sesi belum selesai ditolak
        $lain = Registrasi::where('mahasiswa_id', '!=', $reg->mahasiswa_id)->first();
        $this->post("/mahasiswa/riwayat/{$lain->id}/minta-hasil")->assertForbidden();
        $mendatang = $this->mahasiswa()->registrasi()->where('status', 'aktif')->whereHas('slot', fn ($q) => $q->where('mulai', '>', now()))->first();
        $this->post("/mahasiswa/riwayat/{$mendatang->id}/minta-hasil")->assertForbidden();

        $this->actingAs($this->admin())->get('/admin/permintaan')->assertSee($reg->mahasiswa->nama)->assertSee(route('admin.laporan.pdf', $laporan), false);
        $this->get('/admin/permintaan/'.\App\Models\PermintaanHasil::value('id'))->assertOk()
            ->assertSee('Catatan hasil')->assertSee($laporan->keluhan_utama)->assertSee($laporan->rencana_tindak_lanjut);
        $pdf = $this->get("/admin/laporan/{$laporan->id}/pdf")->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringContainsString("hasil-konseling-{$reg->mahasiswa->nim}-{$laporan->id}.pdf", $pdf->headers->get('content-disposition'));
        $draf = LaporanKonseling::berstatus('Draf')->first();
        $this->get("/admin/laporan/{$draf->id}/pdf")->assertNotFound();
        $this->get("/admin/laporan/{$draf->id}")->assertNotFound();
    }

    public function test_admin_downloads_selected_reports_as_zip(): void
    {
        $ids = LaporanKonseling::sudahDikirim()->take(2)->pluck('id')->all();
        $draf = LaporanKonseling::berstatus('Draf')->value('id');

        $res = $this->actingAs($this->admin())->post('/admin/laporan/zip', ['laporan' => [...$ids, $draf]])->assertOk()->assertDownload();
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($res->baseResponse->getFile()->getPathname()));
        $this->assertSame(2, $zip->numFiles); // draf tidak ikut
        $this->assertStringStartsWith('%PDF', $zip->getFromIndex(0));
        $this->assertLessThan(150_000, strlen($zip->getFromIndex(0)), '20 PDF harus muat di batas respons Vercel');
        $zip->close();

        $this->post('/admin/laporan/zip', [])->assertSessionHasErrors('laporan');
        $this->actingAs($this->konselor())->post('/admin/laporan/zip', ['laporan' => $ids])->assertForbidden();
    }

    public function test_long_lists_are_paginated_and_actions_stay_reachable(): void
    {
        $daftar = $this->actingAs($this->admin())->get('/admin/laporan')->assertOk()->viewData('daftar');
        $this->assertSame(10, $daftar->perPage());
        $this->get('/admin/laporan')->assertSee(route('admin.laporan.pdf', $daftar->first()), false);
        foreach (['/admin/slot', '/admin/konselor', '/admin/master-data', '/admin/audit-log', '/admin/permintaan'] as $url) {
            $this->get($url.'?page=2')->assertOk();
        }
        $riwayat = $this->actingAs($this->konselor())->get('/konselor/riwayat')->viewData('daftar');
        $this->assertLessThanOrEqual(10, count($riwayat->items()));
        $this->actingAs($this->mahasiswa())->get('/mahasiswa/riwayat?page=2')->assertOk();
    }

    public function test_sample_requests_seeder_is_idempotent(): void
    {
        $this->seed(\Database\Seeders\DemoAwalSeeder::class);
        $this->seed(\Database\Seeders\PermintaanHasilSeeder::class);
        $this->seed(\Database\Seeders\PermintaanHasilSeeder::class);
        $semua = \App\Models\PermintaanHasil::with('registrasi.laporan.statusLaporan')->get();
        $this->assertSame(2, $semua->count());
        $this->assertSame(2, $semua->filter(fn ($p) => $p->registrasi->laporan->terkirim())->count());
    }

    public function test_admin_report_list_searches_student_by_name_or_nim(): void
    {
        $l = LaporanKonseling::sudahDikirim()->with('registrasi.mahasiswa')->first();
        $mhs = $l->registrasi->mahasiswa;
        $this->actingAs($this->admin());
        foreach ([$mhs->nama, strtoupper($mhs->nama), substr($mhs->nama, 1, 4), $mhs->nim, substr($mhs->nim, 4, 5)] as $kata) {
            $ids = collect($this->get('/admin/laporan?cari='.urlencode($kata))->assertOk()->viewData('daftar')->items())->pluck('id');
            $this->assertTrue($ids->contains($l->id), "cari '{$kata}'");
        }
        $semua = $this->get('/admin/laporan')->viewData('daftar')->total();
        $hasil = $this->get('/admin/laporan?cari='.urlencode($mhs->nim))->viewData('daftar');
        $this->assertLessThan($semua, $hasil->total());
        $this->assertSame(0, $this->get('/admin/laporan?cari=tidakada999')->viewData('daftar')->total());
        $this->get('/admin/laporan?cari=%25')->assertOk(); // karakter khusus LIKE tidak mencocokkan semua
        $this->assertSame(0, $this->get('/admin/laporan?cari=%25')->viewData('daftar')->total());
    }

    public function test_admin_report_list_filters_by_counselor_and_sorts_by_last_sent(): void
    {
        $konselor = $this->konselor()->konselor;
        // Setiap pilihan urutan di formulir (termasuk bawaan) harus diterima
        foreach (['kirim_baru', 'kirim_lama', 'sesi_baru', 'sesi_lama'] as $urut) {
            $this->actingAs($this->admin())->get("/admin/laporan?konselor={$konselor->id}&urut={$urut}&dari=&sampai=")->assertOk()->assertSessionHasNoErrors();
        }
        $daftar = $this->actingAs($this->admin())->get('/admin/laporan?konselor='.$konselor->id)->assertOk()->viewData('daftar');
        $this->assertNotEmpty($daftar->items());
        foreach ($daftar as $l) {
            $this->assertSame($konselor->id, $l->registrasi->slot->konselor_id);
            $this->assertTrue($l->terkirim());
        }
        $kirim = collect($daftar->items())->map(fn ($l) => $l->waktuStatus('Diajukan')?->timestamp ?? 0);
        $this->assertSame($kirim->sortDesc()->values()->all(), $kirim->values()->all());
    }

    public function test_demo_reset_leaves_finished_and_waiting_sessions_and_five_counselors(): void
    {
        $sabtu = SlotJadwal::create(['konselor_id' => 1, 'mulai' => '2026-12-12 09:00', 'selesai' => '2026-12-12 10:00']);
        Registrasi::create(['slot_jadwal_id' => $sabtu->id, 'mahasiswa_id' => $this->mahasiswa()->id, 'jenis_layanan_id' => 1]);
        Carbon::setTestNow('2026-12-11 09:00:00');
        $this->seed(\Database\Seeders\DemoAwalSeeder::class);

        // 7 sesi tuntas + 4 menunggu ditinjau (2 baru, 2 sudah direvisi) + 2 draf
        $this->assertSame(13, Registrasi::count());
        $this->assertSame(2, LaporanKonseling::berstatus('Draf')->count());
        $this->assertSame(7, LaporanKonseling::berstatus('Disetujui')->count());
        $this->assertSame(4, LaporanKonseling::berstatus('Diajukan')->count());
        $this->assertSame(2, LaporanKonseling::berstatus('Diajukan')->whereNotNull('catatan_revisi')->count());
        $mahasiswa = Registrasi::with('mahasiswa', 'slot')->get();
        // Akun demo Rizky dan Ahmad masing-masing 2 sesi tuntas
        $this->assertSame(['1202220045' => 2, '1202220058' => 2, '1202220090' => 1, '1202220118' => 1, '1202220137' => 2, '1202220172' => 2, '1202220211' => 3],
            $mahasiswa->countBy('mahasiswa.nim')->sortKeys()->all());
        // Tidak ada slot dipakai dua kali
        $this->assertCount(13, $mahasiswa->pluck('slot_jadwal_id')->unique());
        $mahasiswa->each(fn ($r) => $this->assertTrue($r->slot->mulai->between(now()->subWeek(), now()), 'dalam seminggu terakhir'));
        $this->assertSame(5, \App\Models\Konselor::count());
        $this->assertFalse(SlotJadwal::whereDate('mulai', '2026-12-12')->exists());
        $this->assertSame(['Daring', 'Luring'], \App\Models\JenisLayanan::orderBy('nama')->pluck('nama')->all());
        // Kategori tiap laporan termasuk spesialisasi konselornya; status tercatat lengkap di audit log
        foreach (LaporanKonseling::all() as $l) {
            $this->assertTrue($l->registrasi->slot->konselor->kategoriKeluhan->contains($l->kategori_keluhan_id));
            $this->assertSame($l->status(), \App\Models\AuditLog::where('entitas_id', $l->id)->where('entitas', 'laporan_konseling')->latest('dibuat_pada')->value('status_sesudah'));
        }
        // Halaman tetap tampil dengan data sedikit
        $this->actingAs($this->admin())->get('/admin/dashboard')->assertOk();
        $this->actingAs($this->admin())->get('/admin/laporan')->assertOk()->assertSee('Laporan Konseling');
        // Menjalankan ulang LaporanMenungguSeeder tidak menggandakan data
        $this->seed(\Database\Seeders\LaporanMenungguSeeder::class);
        $this->assertSame(13, Registrasi::count());
        $this->actingAs($this->mahasiswa())->get('/mahasiswa/riwayat')->assertOk();
    }

    public function test_guests_and_wrong_roles_are_blocked(): void
    {
        $this->get('/mahasiswa')->assertRedirect('/masuk');
        $this->get('/admin')->assertRedirect('/admin/masuk');
        $this->actingAs($this->mahasiswa())->get('/admin')->assertForbidden();
        // Beranda admin sudah dihapus: /admin langsung ke Dashboard
        $this->actingAs($this->admin())->get('/admin')->assertRedirect('/admin/dashboard');
        $this->actingAs($this->konselor())->get('/mahasiswa')->assertForbidden();
    }

    public function test_admin_logs_in_directly_with_single_sso_account(): void
    {
        $this->get('/admin/masuk')->assertOk()->assertSee('Masuk sebagai Admin')->assertDontSee('name="password"', false);
        $this->get('/masuk')->assertSee(route('masuk.sso', ['peran' => 'admin']), false);
        // Akun selain admin.konseling ditolak; tanpa pilihan akun langsung masuk sebagai admin.konseling
        $this->get('/masuk/sso?peran=admin&akun=rudi.hartono@telkomuniversity.ac.id')->assertRedirect('/masuk/gagal');
        $this->assertGuest();
        $this->get('/masuk/sso?peran=admin')->assertRedirect('/admin/dashboard');
        $this->assertAuthenticatedAs($this->admin());
        $this->assertDatabaseHas('audit_log', ['aksi' => 'login_admin', 'pengguna_id' => $this->admin()->id]);
    }

    public function test_dev_sso_logs_in_demo_accounts(): void
    {
        // Konselor memilih dari 5 akun demo dulu; akun di luar daftar ditolak
        $this->get('/masuk/sso?peran=konselor')->assertOk()->assertSee('Nurul Astria Putri')->assertSee('Gelius Anto Judho')->assertSee('Rahmi Dahnan')->assertSee('Magdalena Hanoum')->assertSee('Nina Ratna Maulina');
        $this->assertGuest();
        $this->get('/masuk/sso?peran=konselor&akun=admin.konseling@telkomuniversity.ac.id')->assertRedirect('/masuk/gagal');
        $this->assertGuest();
        $this->get('/masuk/sso?peran=konselor&akun=nurul.astria@telkomuniversity.ac.id')->assertRedirect('/konselor');
        $this->assertAuthenticatedAs($this->konselor());
    }

    public function test_demo_login_only_outside_local_when_flag_is_on(): void
    {
        app()['env'] = 'production';
        config(['app.demo_login' => false]);
        $this->get('/masuk/sso?peran=mahasiswa')->assertNotFound();
        config(['app.demo_login' => true]);
        $this->get('/masuk/sso?peran=mahasiswa&akun=1202220137')->assertRedirect('/mahasiswa');
        $this->assertAuthenticatedAs($this->mahasiswa());
    }

    public function test_demo_student_login_offers_two_accounts(): void
    {
        $this->get('/masuk/sso?peran=mahasiswa')->assertOk()->assertSee('Rizky Pratama')->assertSee('Ahmad Fauzi');
        $this->assertGuest();

        $this->get('/masuk/sso?peran=mahasiswa&akun=1202220045')->assertRedirect('/mahasiswa');
        $this->assertAuthenticatedAs(\App\Models\User::where('nim', '1202220045')->first());
    }

    public function test_demo_student_login_rejects_accounts_outside_the_list(): void
    {
        $this->get('/masuk/sso?peran=mahasiswa&akun=1202220058')->assertRedirect('/masuk/gagal');
        $this->assertGuest();
    }

    public function test_registration_succeeds_once_and_second_student_is_rejected(): void
    {
        $slot = $this->slotBebas();
        $form = ['slot_jadwal_id' => $slot->id, 'jenis_layanan_id' => 1];

        $this->actingAs($this->mahasiswa())->post('/mahasiswa/registrasi', $form)->assertSessionHas('berhasil');
        $other = User::where('peran', 'mahasiswa')->where('id', '!=', $this->mahasiswa()->id)->first();
        $this->actingAs($other)->post('/mahasiswa/registrasi', $form)->assertSessionHas('diambil');

        $this->assertSame(1, Registrasi::where('slot_jadwal_id', $slot->id)->where('status', 'aktif')->count());
        $this->assertDatabaseHas('audit_log', ['aksi' => 'registrasi', 'pengguna_id' => $this->mahasiswa()->id]);
    }

    public function test_selected_slot_is_held_until_confirm_and_other_student_is_rejected(): void
    {
        $slot = $this->slotBebas();
        $rizky = $this->mahasiswa();
        $other = User::where('peran', 'mahasiswa')->where('id', '!=', $rizky->id)->first();

        $this->actingAs($rizky)->post('/mahasiswa/registrasi/tahan', ['slot_jadwal_id' => $slot->id])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame($rizky->id, $slot->fresh()->ditahan_oleh);

        // Mahasiswa lain tidak bisa memilih maupun langsung mendaftar slot yang sedang ditahan
        $this->actingAs($other)->post('/mahasiswa/registrasi/tahan', ['slot_jadwal_id' => $slot->id])->assertSessionHasErrors('slot');
        $this->actingAs($other)->post('/mahasiswa/registrasi', ['slot_jadwal_id' => $slot->id, 'jenis_layanan_id' => 1])->assertSessionHas('diambil');
        $this->actingAs($other)->get('/mahasiswa/registrasi?konselor='.$slot->konselor_id.'&tanggal='.$slot->mulai->toDateString())->assertSee('Sedang dipilih');

        $this->actingAs($rizky)->post('/mahasiswa/registrasi', ['slot_jadwal_id' => $slot->id, 'jenis_layanan_id' => 1])->assertSessionHas('berhasil');
        $this->assertNull($slot->fresh()->ditahan_oleh);
        $this->assertSame($rizky->id, $slot->registrasiAktif()->value('mahasiswa_id'));
    }

    public function test_hold_is_released_on_cancel_new_choice_or_expiry(): void
    {
        [$a, $b] = SlotJadwal::where('aktif', true)->where('mulai', '>', now()->addDay())->doesntHave('registrasiAktif')->take(2)->get();
        $rizky = $this->mahasiswa();
        $other = User::where('peran', 'mahasiswa')->where('id', '!=', $rizky->id)->first();

        // Memilih slot lain melepas kunci slot sebelumnya
        $this->assertTrue(SlotJadwal::tahan($a->id, $rizky->id));
        $this->assertTrue(SlotJadwal::tahan($b->id, $rizky->id));
        $this->assertNull($a->fresh()->ditahan_oleh);

        // Batalkan pilihan
        $this->actingAs($rizky)->post('/mahasiswa/registrasi/lepas')->assertRedirect();
        $this->assertNull($b->fresh()->ditahan_oleh);

        // Kunci kedaluwarsa setelah TAHAN_MENIT
        $this->assertTrue(SlotJadwal::tahan($a->id, $rizky->id));
        $this->assertFalse(SlotJadwal::tahan($a->id, $other->id));
        Carbon::setTestNow(now()->addMinutes(SlotJadwal::TAHAN_MENIT)->addSecond());
        $this->assertTrue(SlotJadwal::tahan($a->id, $other->id));
    }

    public function test_one_session_per_week(): void
    {
        $rizky = $this->mahasiswa();
        Carbon::setTestNow('2027-03-01 08:00:00'); // Senin di minggu yang masih kosong
        $buat = fn ($konselor, $mulai) => SlotJadwal::create(['konselor_id' => $konselor, 'mulai' => $mulai, 'selesai' => Carbon::parse($mulai)->addHour()]);
        [$rabu, $jumat, $senin] = [$buat(1, '2027-03-03 09:00'), $buat(2, '2027-03-05 09:00'), $buat(2, '2027-03-08 09:00')];
        $daftar = fn ($slot) => $this->actingAs($rizky)->post('/mahasiswa/registrasi', ['slot_jadwal_id' => $slot->id, 'jenis_layanan_id' => 1]);

        $daftar($rabu)->assertSessionHas('berhasil');
        // Hari dan konselor lain di minggu yang sama ditolak, baik saat memilih maupun mendaftar
        $daftar($jumat)->assertSessionHasErrors('slot');
        $this->post('/mahasiswa/registrasi/tahan', ['slot_jadwal_id' => $jumat->id])->assertSessionHasErrors('slot');
        $this->get('/mahasiswa/registrasi?konselor=2&tanggal=2027-03-05')->assertSee('Satu minggu hanya untuk satu sesi')
            ->assertViewHas('tanggal', '2027-03-08') // diarahkan ke minggu yang kosong
            ->assertSeeInOrder(['Maret 2027', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'])
            ->assertViewHas('bebas', fn ($b) => ! $b->contains('2027-03-05'))
            ->assertDontSee('name="slot_jadwal_id" value="'.$jumat->id.'"', false);
        $this->assertFalse($jumat->registrasiAktif()->exists());
        session()->forget('errors');
        $this->get('/mahasiswa/registrasi')->assertSee('Satu minggu hanya untuk satu sesi');
        // Senin minggu berikutnya sudah boleh
        $daftar($senin)->assertSessionHas('berhasil');
        // Sesi yang dibatalkan tidak dihitung
        $reg = $rabu->registrasiAktif()->first();
        $this->post("/mahasiswa/riwayat/{$reg->id}/batalkan")->assertSessionHas('status');
        $daftar($jumat)->assertSessionHas('berhasil');
    }

    public function test_cancellation_is_allowed_until_two_days_before_the_session(): void
    {
        $rizky = $this->mahasiswa();
        $reg = $rizky->registrasi()->where('status', 'aktif')->whereHas('slot', fn ($q) => $q->where('mulai', '>', now()))->first();

        $this->actingAs(User::where('peran', 'mahasiswa')->where('id', '!=', $rizky->id)->first())->post("/mahasiswa/riwayat/{$reg->id}/batalkan")->assertForbidden();

        Carbon::setTestNow($reg->slot->mulai->copy()->startOfDay()->subDay()); // 00.00 di hari H-1: sudah lewat
        $this->actingAs($rizky)->post("/mahasiswa/riwayat/{$reg->id}/batalkan")->assertSessionHasErrors('batal');

        Carbon::setTestNow($reg->slot->mulai->copy()->startOfDay()->subDay()->subSecond());
        $this->actingAs($rizky)->post("/mahasiswa/riwayat/{$reg->id}/batalkan")->assertSessionHas('status');
        $this->assertSame('dibatalkan', $reg->fresh()->status);
    }

    public function test_counselor_cannot_open_another_counselors_report(): void
    {
        $dewi = $this->konselor();
        $foreign = LaporanKonseling::whereHas('registrasi.slot', fn ($q) => $q->where('konselor_id', '!=', $dewi->konselor->id))->first();
        $this->actingAs($dewi)->get("/konselor/laporan/{$foreign->registrasi_id}/lihat")->assertNotFound();
    }

    public function test_counselor_fills_and_submits_report(): void
    {
        $reg = Registrasi::where('status', 'aktif')->doesntHave('laporan')->whereHas('slot', fn ($q) => $q->where('mulai', '<', now()))->first();
        $dewi = $reg->slot->konselor->pengguna; // konselor pemilik sesi yang belum dilaporkan
        $milik = $reg->slot->konselor->kategoriKeluhan;
        $lain = \App\Models\KategoriKeluhan::whereNotIn('id', $milik->pluck('id'))->value('id');
        $form = ['tanggal_laporan' => now()->toDateString(), 'kategori_keluhan_id' => $milik->first()->id, 'tingkat_urgensi_id' => 2,
            'keluhan_utama' => 'Sulit fokus belajar.', 'rencana_tindak_lanjut' => 'Sesi lanjutan dua minggu lagi.'];

        // Pilihan kategori hanya spesialisasi konselor; jenis layanan tidak diisi ulang
        $this->actingAs($dewi)->get("/konselor/laporan/{$reg->id}")->assertOk()->assertSee($milik->first()->nama)->assertDontSee('name="jenis_layanan_id"', false);
        $this->actingAs($dewi)->post("/konselor/laporan/{$reg->id}", ['kategori_keluhan_id' => $lain] + $form)->assertSessionHasErrors('kategori_keluhan_id');

        $this->actingAs($dewi)->post("/konselor/laporan/{$reg->id}", ['keluhan_utama' => ''] + $form)->assertSessionHasErrors('keluhan_utama');
        $this->actingAs($dewi)->post("/konselor/laporan/{$reg->id}", ['tanggal_laporan' => $reg->slot->mulai->copy()->subDay()->toDateString()] + $form)->assertSessionHasErrors('tanggal_laporan');

        $this->actingAs($dewi)->post("/konselor/laporan/{$reg->id}", $form + ['aksi' => 'draf']);
        $this->assertSame('Draf', $reg->fresh()->laporan->status());
        $this->assertSame($reg->jenis_layanan_id, $reg->fresh()->laporan->jenis_layanan_id);
        $this->actingAs($dewi)->post("/konselor/laporan/{$reg->id}", $form + ['aksi' => 'ajukan'])->assertRedirect('/konselor/riwayat');
        $this->assertSame('Diajukan', $reg->fresh()->laporan->status());
        $this->actingAs($dewi)->post("/konselor/laporan/{$reg->id}", $form + ['aksi' => 'draf'])->assertForbidden();
        $this->actingAs($this->admin())->get('/admin/laporan')->assertSee($reg->mahasiswa->nama); // langsung masuk tanpa persetujuan
    }

    public function test_upcoming_session_shows_detail_and_teams_link(): void
    {
        $reg = $this->mahasiswa()->registrasi()->where('status', 'aktif')->whereHas('slot', fn ($q) => $q->where('mulai', '>', now()))->first();
        $id = fn ($nama) => \App\Models\JenisLayanan::where('nama', $nama)->value('id');

        $reg->update(['jenis_layanan_id' => $id('Daring')]);
        $this->actingAs($this->mahasiswa())->get('/mahasiswa/riwayat?status=terjadwal')->assertOk()
            ->assertSee(route('mahasiswa.sesi', $reg), false)->assertSee(route('mahasiswa.rapat', $reg), false)->assertSee('Link Ms. Teams');
        $this->get("/mahasiswa/riwayat/{$reg->id}")->assertOk()->assertSee('Link Ms. Teams');
        $this->get('/mahasiswa')->assertSee('Lihat Detail')->assertSee('/mahasiswa/riwayat/', false);
        $this->get("/mahasiswa/riwayat/{$reg->id}/rapat")->assertOk()->assertSee('Simulasi');

        $reg->update(['jenis_layanan_id' => $id('Luring')]);
        $this->get('/mahasiswa/riwayat?status=terjadwal')->assertSee('Ruang Konseling')->assertDontSee('Link Ms. Teams');
        $this->get("/mahasiswa/riwayat/{$reg->id}/rapat")->assertNotFound();

        $lain = Registrasi::where('mahasiswa_id', '!=', $this->mahasiswa()->id)->first();
        $this->get("/mahasiswa/riwayat/{$lain->id}")->assertNotFound();
    }

    public function test_slot_and_counselor_forms_have_their_own_pages(): void
    {
        $slot = SlotJadwal::doesntHave('registrasiAktif')->where('mulai', '>', now())->first();
        $konselor = $this->konselor()->konselor;
        $this->actingAs($this->admin());
        $this->get('/admin/slot')->assertSee(route('admin.slot.baru'), false)->assertDontSee('name="jam_mulai"', false);
        $this->get('/admin/konselor')->assertSee(route('admin.konselor.ubah', $konselor), false)->assertDontSee('name="spesialisasi[]"', false);
        $this->get('/admin/slot/baru')->assertOk()->assertSee('name="jam_mulai"', false);
        $this->get("/admin/slot/{$slot->id}/ubah")->assertOk()->assertSee('Edit Slot');
        $this->get('/admin/konselor/baru')->assertOk()->assertSee('name="spesialisasi[]"', false);
        $this->get("/admin/konselor/{$konselor->id}/ubah")->assertOk()->assertSee($konselor->pengguna->email);
        $terisi = SlotJadwal::has('registrasiAktif')->first();
        $this->get("/admin/slot/{$terisi->id}/ubah")->assertForbidden();
        // Riwayat mahasiswa: tanpa tab Semua, bawaan Mendatang
        $this->actingAs($this->mahasiswa())->get('/mahasiswa/riwayat')->assertViewHas('tab', 'terjadwal')->assertDontSee('Semua (');
        $this->assertSame('rizkypratama@student.telkomuniversity.ac.id', $this->mahasiswa()->email);
    }

    public function test_logout_always_returns_to_the_main_login_page(): void
    {
        $this->actingAs($this->admin())->post('/keluar')->assertRedirect('/masuk');
        $this->assertGuest();
    }

    public function test_admin_slot_overlap_is_rejected(): void
    {
        $dewi = $this->konselor()->konselor;
        $form = ['konselor_id' => $dewi->id, 'tanggal' => '2026-12-21', 'jam_mulai' => '09:00', 'jam_selesai' => '10:00', 'lokasi' => 'Onsite, Ruang Konseling'];
        $this->actingAs($this->admin())->post('/admin/slot', $form)->assertSessionHas('status');
        $this->actingAs($this->admin())->post('/admin/slot', ['jam_mulai' => '09:00', 'jam_selesai' => '11:00'] + $form)->assertSessionHasErrors('jam_mulai');
        // Sabtu ditolak: kalender mahasiswa hanya Senin–Jumat
        $this->post('/admin/slot', ['tanggal' => '2026-12-19'] + $form)->assertSessionHasErrors('tanggal');
    }

    public function test_admin_registers_counselor_with_campus_email_only(): void
    {
        $this->actingAs($this->admin())->post('/admin/konselor', ['email' => 'baru@gmail.com', 'nama' => 'Baru, M.Psi.'])->assertSessionHasErrors('email');
        $this->actingAs($this->admin())->post('/admin/konselor', ['email' => 'baru@telkomuniversity.ac.id', 'nama' => 'Baru, M.Psi.'])->assertSessionHas('status');
        $this->assertDatabaseHas('pengguna', ['email' => 'baru@telkomuniversity.ac.id', 'peran' => 'konselor', 'password' => null]);
    }

    public function test_master_data_is_deactivated_not_deleted_and_status_is_locked(): void
    {
        $this->actingAs($this->admin())->post('/admin/master-data/kategori_keluhan/1/status');
        $this->assertDatabaseHas('kategori_keluhan', ['id' => 1, 'aktif' => false]);
        $this->actingAs($this->admin())->post('/admin/master-data/status_laporan', ['nama' => 'Arsip'])->assertForbidden();
    }
}
