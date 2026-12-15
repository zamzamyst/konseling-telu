<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\JenisLayanan;
use App\Models\KategoriKeluhan;
use App\Models\Konselor;
use App\Models\LaporanKonseling;
use App\Models\PermintaanHasil;
use App\Models\SlotJadwal;
use App\Models\StatusLaporan;
use App\Models\TingkatUrgensi;
use App\Models\User;
use App\Support\Looker;
use App\Support\Statistik;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use ZipArchive;

class AdminController extends Controller
{
    // tabel => [model, label, bisa diubah]. Status laporan & tingkat urgensi dipakai alur sistem, jadi hanya dibaca.
    private const MASTER = [
        'kategori_keluhan' => [KategoriKeluhan::class, 'Kategori keluhan', true, 'kategori_keluhan_id'],
        'jenis_layanan' => [JenisLayanan::class, 'Jenis layanan', true, 'jenis_layanan_id'],
        'tingkat_urgensi' => [TingkatUrgensi::class, 'Tingkat urgensi', false, 'tingkat_urgensi_id'],
        'status_laporan' => [StatusLaporan::class, 'Status laporan', false, 'status_laporan_id'],
    ];

    private const RELASI_LAPORAN = ['registrasi.mahasiswa', 'registrasi.slot.konselor.pengguna', 'kategoriKeluhan', 'tingkatUrgensi', 'statusLaporan', 'riwayatStatus'];

    // Dashboard layanan: angka agregat tanpa identitas mahasiswa
    public function dashboard(Request $request)
    {
        $rentang = array_key_exists((string) $request->query('rentang'), Statistik::RENTANG) ? (string) $request->query('rentang') : '6';
        [$dari, $sampai] = Statistik::batas($rentang);

        return view('admin.dashboard', ['s' => Statistik::hitung($dari, $sampai), 'rentang' => $rentang, 'dari' => $dari, 'sampai' => $sampai->copy()->subDay()]);
    }

    // Laporan Looker Studio untuk analisis lanjutan; URL embed dari LOOKER_EMBED_URL
    public function analisis()
    {
        return view('admin.analisis', ['url' => Looker::urlEmbed(), 'buka' => Looker::urlBuka()]);
    }

    // Semua laporan yang sudah dikirim konselor; bisa disaring per konselor dan tanggal sesi
    public function laporan(Request $request)
    {
        $filter = $request->validate([
            'cari' => 'nullable|string|max:100', 'konselor' => 'nullable|integer', 'dari' => 'nullable|date', 'sampai' => 'nullable|date',
            'urut' => 'nullable|in:kirim_baru,kirim_lama,sesi_baru,sesi_lama',
        ]);
        $urut = $filter['urut'] ?? 'kirim_baru';
        $kolom = str_starts_with($urut, 'kirim')
            ? AuditLog::selectRaw('max(dibuat_pada)')->where('entitas', 'laporan_konseling')->where('status_sesudah', 'Diajukan')->whereColumn('entitas_id', 'laporan_konseling.id')
            : SlotJadwal::select('slot_jadwal.mulai')->join('registrasi', 'registrasi.slot_jadwal_id', '=', 'slot_jadwal.id')->whereColumn('registrasi.id', 'laporan_konseling.registrasi_id');

        $daftar = LaporanKonseling::sudahDikirim()->with(self::RELASI_LAPORAN)
            ->when($filter['cari'] ?? null, function ($q, $cari) {
                // Nama tanpa memperhatikan huruf besar/kecil (LIKE PostgreSQL membedakannya), NIM sebagian
                $kata = '%'.addcslashes(mb_strtolower(trim($cari)), '%_\\').'%';
                $q->whereHas('registrasi.mahasiswa', fn ($m) => $m->whereRaw('lower(nama) like ?', [$kata])->orWhere('nim', 'like', $kata));
            })
            ->when($filter['konselor'] ?? null, fn ($q, $id) => $q->whereHas('registrasi.slot', fn ($s) => $s->where('konselor_id', $id)))
            ->when($filter['dari'] ?? null, fn ($q, $d) => $q->whereHas('registrasi.slot', fn ($s) => $s->whereDate('mulai', '>=', $d)))
            ->when($filter['sampai'] ?? null, fn ($q, $d) => $q->whereHas('registrasi.slot', fn ($s) => $s->whereDate('mulai', '<=', $d)))
            ->orderBy($kolom, str_ends_with($urut, 'lama') ? 'asc' : 'desc')->orderByDesc('id')->paginate(10)->withQueryString();
        $konselorList = Konselor::with('pengguna')->orderBy('id')->get();

        return view('admin.laporan', compact('daftar', 'konselorList', 'filter', 'urut'));
    }

    public function laporanLihat(LaporanKonseling $laporan)
    {
        abort_unless($laporan->terkirim(), 404);

        return view('admin.laporan-lihat', ['laporan' => $laporan, 'r' => $laporan->untukTampilan()]);
    }

    public function pdf(LaporanKonseling $laporan)
    {
        abort_unless($laporan->terkirim(), 404);

        return $laporan->unduhPdf();
    }

    // Unduh beberapa PDF sekaligus; dibatasi satu halaman daftar (20) agar tidak melewati batas waktu server
    public function zip(Request $request)
    {
        $data = $request->validate(['laporan' => 'required|array|max:20', 'laporan.*' => 'integer'],
            ['laporan.required' => 'Pilih minimal satu laporan.']);
        $daftar = LaporanKonseling::sudahDikirim()->with(self::RELASI_LAPORAN)->findMany($data['laporan']);
        abort_if($daftar->isEmpty(), 404);

        $berkas = tempnam(sys_get_temp_dir(), 'zip');
        $zip = new ZipArchive;
        $zip->open($berkas, ZipArchive::OVERWRITE);
        foreach ($daftar as $laporan) {
            $zip->addFromString($laporan->namaPdf(), $laporan->buatPdf()->output());
        }
        $zip->close();

        return response()->download($berkas, 'laporan-konseling-'.now()->format('Ymd-His').'.zip')->deleteFileAfterSend();
    }

    // Permintaan hasil konseling dari mahasiswa; PDF dikirim admin di luar sistem
    public function permintaan()
    {
        // Hanya permintaan yang laporannya sudah dikirim konselor, jadi PDF selalu bisa diunduh
        $daftar = PermintaanHasil::with('registrasi.mahasiswa', 'registrasi.slot.konselor.pengguna', 'registrasi.laporan')
            ->whereHas('registrasi.laporan', fn ($q) => $q->sudahDikirim())
            ->latest('diajukan_pada')->latest('id')->paginate(10);

        return view('admin.permintaan', compact('daftar'));
    }

    public function permintaanLihat(PermintaanHasil $permintaan)
    {
        abort_unless($permintaan->registrasi->laporan?->terkirim(), 404);

        return view('admin.permintaan-lihat', ['permintaan' => $permintaan, 'r' => $permintaan->registrasi]);
    }

    public function slot(Request $request)
    {
        $konselorList = Konselor::with('pengguna')->orderBy('id')->get();
        $minggu = Carbon::parse($request->query('minggu', now()->startOfWeek()->toDateString()))->startOfWeek();
        $slots = SlotJadwal::with('konselor.pengguna', 'registrasiAktif.mahasiswa')
            ->when($request->query('konselor'), fn ($q, $id) => $q->where('konselor_id', $id))
            ->whereBetween('mulai', [$minggu, $minggu->copy()->endOfWeek()])->orderBy('mulai')->orderBy('id')->paginate(10)->withQueryString();
        $mingguList = collect(range(-2, 4))->mapWithKeys(function ($i) {
            $m = now()->startOfWeek()->addWeeks($i);

            return [$m->toDateString() => $m->translatedFormat('j M').' – '.$m->copy()->addDays(4)->translatedFormat('j M Y')];
        });

        return view('admin.slot', compact('konselorList', 'slots', 'minggu', 'mingguList'));
    }

    public function slotForm(?SlotJadwal $slot = null)
    {
        abort_if($slot?->registrasiAktif()->exists(), 403, 'Slot yang sudah terisi tidak dapat diubah.');

        return view('admin.slot-form', ['edit' => $slot, 'konselorList' => Konselor::with('pengguna')->orderBy('id')->get()]);
    }

    // FR-02: slot baru tidak boleh bertabrakan dengan slot lain milik konselor yang sama; slot terisi tidak dapat diubah
    public function slotSimpan(Request $request, ?SlotJadwal $slot = null)
    {
        abort_if($slot?->registrasiAktif()->exists(), 403, 'Slot yang sudah terisi tidak dapat diubah.');
        $data = $request->validate([
            'konselor_id' => ['required', Rule::exists('konselor', 'id')->where('aktif', true)],
            'tanggal' => 'required|date|after_or_equal:today',
            'jam_mulai' => 'required|date_format:H:i',
            'jam_selesai' => 'required|date_format:H:i|after:jam_mulai',
            'lokasi' => 'required|string|max:100',
        ]);
        if (Carbon::parse($data['tanggal'])->isWeekend()) {
            return back()->withInput()->withErrors(['tanggal' => 'Slot hanya dapat dibuat pada hari kerja (Senin–Jumat).']);
        }
        $mulai = Carbon::parse("{$data['tanggal']} {$data['jam_mulai']}");
        $selesai = Carbon::parse("{$data['tanggal']} {$data['jam_selesai']}");
        $bentrok = SlotJadwal::where('konselor_id', $data['konselor_id'])->where('aktif', true)
            ->where('mulai', '<', $selesai)->where('selesai', '>', $mulai)->when($slot, fn ($q) => $q->whereKeyNot($slot->id))->exists();
        if ($bentrok) {
            return back()->withInput()->withErrors(['jam_mulai' => 'Slot bertabrakan dengan slot lain milik konselor yang sama.']);
        }
        $slot ??= new SlotJadwal;
        $slot->fill(['konselor_id' => $data['konselor_id'], 'mulai' => $mulai, 'selesai' => $selesai, 'lokasi' => $data['lokasi']])->save();
        AuditLog::catat('kelola_slot', 'slot_jadwal', $slot->id, null, $slot->wasRecentlyCreated ? 'dibuat' : 'diubah');

        return redirect()->route('admin.slot', ['minggu' => $mulai->copy()->startOfWeek()->toDateString()])->with('status', 'Slot tersimpan.');
    }

    public function slotStatus(SlotJadwal $slot)
    {
        abort_if($slot->registrasiAktif()->exists(), 403, 'Slot yang sudah terisi tidak dapat diubah.');
        $slot->update(['aktif' => ! $slot->aktif]);
        AuditLog::catat('kelola_slot', 'slot_jadwal', $slot->id, null, $slot->aktif ? 'aktif' : 'nonaktif');

        return back()->with('status', $slot->aktif ? 'Slot diaktifkan.' : 'Slot dinonaktifkan.');
    }

    public function konselor(Request $request)
    {
        $daftar = Konselor::with('pengguna', 'kategoriKeluhan')->withCount(['slot as slot_aktif' => fn ($q) => $q->where('aktif', true)->where('mulai', '>', now())])->orderBy('id')->paginate(10)->withQueryString();

        return view('admin.konselor', compact('daftar'));
    }

    public function konselorForm(?Konselor $konselor = null)
    {
        $kategoriList = KategoriKeluhan::where('aktif', true)->orderBy('nama')->pluck('nama', 'id');

        return view('admin.konselor-form', ['edit' => $konselor, 'kategoriList' => $kategoriList]);
    }

    // FR-13: email kampus pegawai didaftarkan agar konselor bisa masuk lewat SSO; tidak ada kata sandi
    public function konselorSimpan(Request $request, ?Konselor $konselor = null)
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'regex:/@telkomuniversity\.ac\.id$/i', Rule::unique('pengguna', 'email')->ignore($konselor?->pengguna_id)],
            'nama' => 'required|string|max:100',
            'spesialisasi' => 'nullable|array',
            'spesialisasi.*' => ['integer', Rule::exists('kategori_keluhan', 'id')->where('aktif', true)],
        ], ['email.regex' => 'Harus email pegawai Telkom University (@telkomuniversity.ac.id).']);

        DB::transaction(function () use ($data, &$konselor) {
            $pengguna = $konselor?->pengguna ?? new User(['peran' => 'konselor']);
            $pengguna->fill(['nama' => $data['nama'], 'email' => strtolower($data['email'])])->save();
            $konselor ??= new Konselor(['pengguna_id' => $pengguna->id]);
            $konselor->save();
            $konselor->kategoriKeluhan()->sync($data['spesialisasi'] ?? []);
            AuditLog::catat('kelola_konselor', 'konselor', $konselor->id, null, $konselor->wasRecentlyCreated ? 'dibuat' : 'diubah');
        });

        return redirect()->route('admin.konselor')->with('status', 'Data konselor tersimpan.');
    }

    public function konselorStatus(Konselor $konselor)
    {
        $konselor->update(['aktif' => ! $konselor->aktif]);
        AuditLog::catat('kelola_konselor', 'konselor', $konselor->id, null, $konselor->aktif ? 'aktif' : 'nonaktif');

        return back()->with('status', $konselor->aktif ? 'Konselor diaktifkan.' : 'Konselor dinonaktifkan dan tidak dapat dipilih untuk slot baru.');
    }

    public function master(Request $request)
    {
        $tabel = array_key_exists($request->query('tabel'), self::MASTER) ? $request->query('tabel') : 'kategori_keluhan';
        [$model, $label, $bisaDiubah, $fk] = self::MASTER[$tabel];
        $pakai = LaporanKonseling::selectRaw("$fk as id, count(*) as n")->groupBy($fk)->pluck('n', 'id');
        $nilai = $model::orderBy('id')->paginate(10)->withQueryString()->through(fn ($m) => tap($m, fn ($m) => $m->dipakai = $pakai[$m->id] ?? 0));
        $edit = $bisaDiubah && $request->query('edit') ? $model::find((int) $request->query('edit')) : null;
        $tabs = collect(self::MASTER)->map(fn ($m, $t) => $m[1].' ('.$m[0]::count().')')->all();

        return view('admin.master', compact('tabel', 'label', 'bisaDiubah', 'nilai', 'edit', 'tabs'));
    }

    public function masterSimpan(Request $request, string $tabel, ?int $id = null)
    {
        [$model, , $bisaDiubah] = self::MASTER[$tabel] ?? abort(404);
        abort_unless($bisaDiubah, 403);
        $data = $request->validate(['nama' => ['required', 'string', 'max:50', Rule::unique($tabel, 'nama')->ignore($id)]],
            ['nama.unique' => 'Nama sudah ada di kategori ini.']);
        $item = $id ? $model::findOrFail($id) : new $model;
        $item->fill($data)->save();
        AuditLog::catat('kelola_master', $tabel, $item->id, null, $id ? 'diubah' : 'dibuat');

        return redirect()->route('admin.master', ['tabel' => $tabel])->with('status', 'Nilai tersimpan.');
    }

    // Nilai master tidak dihapus agar laporan lama tetap merujuk nilai yang valid (DQ-05)
    public function masterStatus(string $tabel, int $id)
    {
        [$model, , $bisaDiubah] = self::MASTER[$tabel] ?? abort(404);
        abort_unless($bisaDiubah, 403);
        $item = $model::findOrFail($id);
        $item->update(['aktif' => ! $item->aktif]);
        AuditLog::catat('kelola_master', $tabel, $item->id, null, $item->aktif ? 'aktif' : 'nonaktif');

        return back()->with('status', $item->aktif ? 'Nilai diaktifkan.' : 'Nilai dinonaktifkan.');
    }

    public function audit(Request $request)
    {
        $log = AuditLog::with('pengguna')
            ->when(array_key_exists($request->query('aksi'), AuditLog::AKSI), fn ($q) => $q->where('aksi', $request->query('aksi')))
            ->when(in_array($request->query('peran'), ['mahasiswa', 'konselor', 'admin'], true), fn ($q) => $q->whereHas('pengguna', fn ($p) => $p->where('peran', $request->query('peran'))))
            ->when($request->query('tanggal'), fn ($q, $t) => $q->whereDate('dibuat_pada', $t))
            ->latest('dibuat_pada')->latest('id')->paginate(10)->withQueryString();

        return view('admin.audit', compact('log'));
    }
}
