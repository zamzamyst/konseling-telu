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

    public function test_every_screen_renders_for_its_role(): void
    {
        $rizky = $this->mahasiswa();
        $hasil = LaporanKonseling::berstatus('Disetujui')->whereHas('registrasi', fn ($q) => $q->where('mahasiswa_id', $rizky->id))->first();
        foreach (['/mahasiswa', '/mahasiswa/registrasi', '/mahasiswa/riwayat', "/mahasiswa/hasil/{$hasil->id}"] as $url) {
            $this->actingAs($rizky)->get($url)->assertOk()->assertSee('Rizky Pratama');
        }
        $pdf = $this->actingAs($rizky)->get("/mahasiswa/hasil/{$hasil->id}/pdf")->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
        $this->assertStringContainsString("hasil-konseling-{$rizky->nim}-{$hasil->id}.pdf", $pdf->headers->get('content-disposition'));

        $dewi = $this->konselor();
        $laporan = LaporanKonseling::whereHas('registrasi.slot', fn ($q) => $q->where('konselor_id', $dewi->konselor->id))->first();
        foreach (['/konselor', '/konselor/riwayat', "/konselor/laporan/{$laporan->registrasi_id}/lihat"] as $url) {
            $this->actingAs($dewi)->get($url)->assertOk()->assertSee('Nurul Astria Putri');
        }

        $diajukan = LaporanKonseling::berstatus('Diajukan')->first();
        foreach (['/admin/dashboard', '/admin/analisis', '/admin/peninjauan', '/admin/peninjauan?status=Revisi', "/admin/peninjauan/{$diajukan->id}", '/admin/slot', '/admin/konselor',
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
        $this->actingAs($this->admin())->get('/admin/dashboard?rentang=semua')->assertSee('Sesi terlaksana')->assertSee('Kategori keluhan');
    }

    public function test_dashboard_numbers_match_the_database(): void
    {
        [$dari, $sampai] = \App\Support\Statistik::batas('semua');
        $s = \App\Support\Statistik::hitung($dari, $sampai);
        $laporan = LaporanKonseling::whereHas('registrasi.slot', fn ($q) => $q->where('mulai', '>=', $dari)->where('mulai', '<', $sampai))->count();

        $this->assertSame($laporan, array_sum($s['laporan']));
        $this->assertSame($laporan, array_sum($s['urgensi']));
        $this->assertSame($laporan, array_sum($s['kategori']));
        $this->assertSame($s['terlaksana'], array_sum($s['sesi']));
        $this->assertLessThanOrEqual(1.0, $s['utilisasi']);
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

    public function test_approved_report_has_view_and_direct_pdf_download(): void
    {
        $setuju = LaporanKonseling::berstatus('Disetujui')->latest('disetujui_pada')->latest('id')->first(); // baris teratas tab Disetujui
        $diajukan = LaporanKonseling::berstatus('Diajukan')->first();

        // Admin: tab Disetujui punya Lihat + Unduh PDF; PDF hanya untuk laporan disetujui
        $this->actingAs($this->admin())->get('/admin/peninjauan?status=Disetujui')->assertSee(route('admin.peninjauan.pdf', $setuju), false);
        $this->actingAs($this->admin())->get("/admin/peninjauan/{$setuju->id}/pdf")->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->actingAs($this->admin())->get("/admin/peninjauan/{$diajukan->id}/pdf")->assertNotFound();

        // Mahasiswa: Lihat membuka detail, Unduh PDF langsung mengunduh
        $pemilik = $setuju->registrasi->mahasiswa;
        $this->actingAs($pemilik)->get('/mahasiswa/riwayat?status=selesai')
            ->assertSee(route('mahasiswa.hasil', $setuju), false)->assertSee(route('mahasiswa.hasil.pdf', $setuju), false);
        $this->actingAs($pemilik)->get("/mahasiswa/hasil/{$setuju->id}/pdf")->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_demo_reset_leaves_finished_and_waiting_sessions_and_five_counselors(): void
    {
        $sabtu = SlotJadwal::create(['konselor_id' => 1, 'mulai' => '2026-12-12 09:00', 'selesai' => '2026-12-12 10:00']);
        Registrasi::create(['slot_jadwal_id' => $sabtu->id, 'mahasiswa_id' => $this->mahasiswa()->id, 'jenis_layanan_id' => 1]);
        Carbon::setTestNow('2026-12-11 09:00:00');
        $this->seed(\Database\Seeders\DemoAwalSeeder::class);

        // 7 sesi tuntas + 4 menunggu ditinjau (2 baru, 2 sudah direvisi)
        $this->assertSame(11, Registrasi::count());
        $this->assertSame(7, LaporanKonseling::berstatus('Disetujui')->count());
        $this->assertSame(4, LaporanKonseling::berstatus('Diajukan')->count());
        $this->assertSame(2, LaporanKonseling::berstatus('Diajukan')->whereNotNull('catatan_revisi')->count());
        $mahasiswa = Registrasi::with('mahasiswa', 'slot')->get();
        // Akun demo Rizky dan Ahmad masing-masing 2 sesi tuntas
        $this->assertSame(['1202220045' => 2, '1202220058' => 2, '1202220090' => 1, '1202220118' => 1, '1202220137' => 2, '1202220172' => 1, '1202220211' => 2],
            $mahasiswa->countBy('mahasiswa.nim')->sortKeys()->all());
        // Tidak ada slot dipakai dua kali
        $this->assertCount(11, $mahasiswa->pluck('slot_jadwal_id')->unique());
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
        $this->actingAs($this->admin())->get('/admin/peninjauan')->assertOk()->assertSee('Menunggu ditinjau (4)');
        // Menjalankan ulang LaporanMenungguSeeder tidak menggandakan data
        $this->seed(\Database\Seeders\LaporanMenungguSeeder::class);
        $this->assertSame(11, Registrasi::count());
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
        $slot = SlotJadwal::where('aktif', true)->where('mulai', '>', now()->addDay())->doesntHave('registrasiAktif')->first();
        $form = ['slot_jadwal_id' => $slot->id, 'jenis_layanan_id' => 1];

        $this->actingAs($this->mahasiswa())->post('/mahasiswa/registrasi', $form)->assertSessionHas('berhasil');
        $other = User::where('peran', 'mahasiswa')->where('id', '!=', $this->mahasiswa()->id)->first();
        $this->actingAs($other)->post('/mahasiswa/registrasi', $form)->assertSessionHas('diambil');

        $this->assertSame(1, Registrasi::where('slot_jadwal_id', $slot->id)->where('status', 'aktif')->count());
        $this->assertDatabaseHas('audit_log', ['aksi' => 'registrasi', 'pengguna_id' => $this->mahasiswa()->id]);
    }

    public function test_selected_slot_is_held_until_confirm_and_other_student_is_rejected(): void
    {
        $slot = SlotJadwal::where('aktif', true)->where('mulai', '>', now()->addDay())->doesntHave('registrasiAktif')->first();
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

    public function test_student_cannot_book_two_sessions_at_the_same_time(): void
    {
        $rizky = $this->mahasiswa();
        $mine = $rizky->registrasi()->where('status', 'aktif')->whereHas('slot', fn ($q) => $q->where('mulai', '>', now()))->first()->slot;
        $sameTime = SlotJadwal::where('mulai', $mine->mulai)->where('konselor_id', '!=', $mine->konselor_id)->doesntHave('registrasiAktif')->first()
            ?? SlotJadwal::create(['konselor_id' => \App\Models\Konselor::where('id', '!=', $mine->konselor_id)->value('id'), 'mulai' => $mine->mulai, 'selesai' => $mine->selesai]);

        $this->actingAs($rizky)->post('/mahasiswa/registrasi', ['slot_jadwal_id' => $sameTime->id, 'jenis_layanan_id' => 1])->assertSessionHasErrors('slot');
        $this->assertFalse($sameTime->registrasiAktif()->exists());
    }

    public function test_status_dates_come_from_audit_log_not_draft_saves(): void
    {
        $revisi = LaporanKonseling::berstatus('Revisi')->first();
        $dikembalikan = $revisi->waktuStatus('Revisi');
        $konselor = $revisi->registrasi->slot->konselor->pengguna;
        Carbon::setTestNow('2026-12-01 15:00:00');
        $this->actingAs($konselor)->post("/konselor/laporan/{$revisi->registrasi_id}", [
            'tanggal_laporan' => $revisi->tanggal_laporan->toDateString(), 'jenis_layanan_id' => $revisi->jenis_layanan_id,
            'kategori_keluhan_id' => $revisi->kategori_keluhan_id, 'tingkat_urgensi_id' => $revisi->tingkat_urgensi_id,
            'keluhan_utama' => $revisi->keluhan_utama, 'rencana_tindak_lanjut' => 'Rencana diperbaiki.', 'aksi' => 'draf',
        ]);

        $this->assertSame('Revisi', $revisi->fresh()->status());
        $this->actingAs($konselor)->get('/konselor')->assertSee('Perbaiki'); // muncul di "Perlu dilaporkan"
        $this->actingAs($this->admin())->get('/admin/peninjauan?status=Revisi')->assertSee($dikembalikan->translatedFormat('j M Y'));
    }

    public function test_cancellation_respects_12_hour_limit_and_ownership(): void
    {
        $rizky = $this->mahasiswa();
        $reg = $rizky->registrasi()->where('status', 'aktif')->whereHas('slot', fn ($q) => $q->where('mulai', '>', now()))->first();

        $this->actingAs(User::where('peran', 'mahasiswa')->where('id', '!=', $rizky->id)->first())->post("/mahasiswa/riwayat/{$reg->id}/batalkan")->assertForbidden();

        Carbon::setTestNow($reg->slot->mulai->copy()->subHours(11));
        $this->actingAs($rizky)->post("/mahasiswa/riwayat/{$reg->id}/batalkan")->assertSessionHasErrors('batal');

        Carbon::setTestNow($reg->slot->mulai->copy()->subHours(13));
        $this->actingAs($rizky)->post("/mahasiswa/riwayat/{$reg->id}/batalkan")->assertSessionHas('status');
        $this->assertSame('dibatalkan', $reg->fresh()->status);
    }

    public function test_student_cannot_open_another_students_result(): void
    {
        $other = LaporanKonseling::berstatus('Disetujui')->whereHas('registrasi', fn ($q) => $q->where('mahasiswa_id', '!=', $this->mahasiswa()->id))->first();
        $this->actingAs($this->mahasiswa())->get("/mahasiswa/hasil/{$other->id}")->assertNotFound();
        $mine = LaporanKonseling::berstatus('Disetujui')->whereHas('registrasi', fn ($q) => $q->where('mahasiswa_id', $this->mahasiswa()->id))->first();
        $this->actingAs($this->mahasiswa())->get("/mahasiswa/hasil/{$mine->id}")->assertDontSee('Tingkat urgensi');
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
    }

    public function test_admin_returns_with_note_and_approves(): void
    {
        [$a, $b] = LaporanKonseling::berstatus('Diajukan')->take(2)->get();

        $this->actingAs($this->admin())->post("/admin/peninjauan/{$a->id}", ['aksi' => 'kembalikan'])->assertSessionHasErrors('catatan_revisi');
        $this->actingAs($this->admin())->post("/admin/peninjauan/{$a->id}", ['aksi' => 'kembalikan', 'catatan_revisi' => 'Lengkapi rencana.']);
        $this->assertSame('Revisi', $a->fresh()->status());

        $this->actingAs($this->admin())->post("/admin/peninjauan/{$b->id}", ['aksi' => 'setujui']);
        $this->assertSame('Disetujui', $b->fresh()->status());
        $this->assertNotNull($b->fresh()->disetujui_pada);
        $this->actingAs($this->admin())->post("/admin/peninjauan/{$b->id}", ['aksi' => 'setujui'])->assertForbidden();
    }

    public function test_admin_slot_overlap_is_rejected(): void
    {
        $dewi = $this->konselor()->konselor;
        $form = ['konselor_id' => $dewi->id, 'tanggal' => '2026-12-21', 'jam_mulai' => '09:00', 'jam_selesai' => '10:00', 'lokasi' => 'Onsite, Ruang Konseling'];
        $this->actingAs($this->admin())->post('/admin/slot', $form)->assertSessionHas('status');
        $this->actingAs($this->admin())->post('/admin/slot', ['jam_mulai' => '09:00', 'jam_selesai' => '11:00'] + $form)->assertSessionHasErrors('jam_mulai');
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
