<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\JenisLayanan;
use App\Models\KategoriKeluhan;
use App\Models\Konselor;
use App\Models\LaporanKonseling;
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

    public function beranda()
    {
        $diajukan = LaporanKonseling::berstatus('Diajukan')->with(self::RELASI_LAPORAN)->get();
        $revisi = LaporanKonseling::berstatus('Revisi')->with('riwayatStatus')->get();

        return view('admin.beranda', [
            'menunggu' => $diajukan->count(),
            'tinggi' => $diajukan->filter(fn ($l) => $l->tingkatUrgensi->nama === 'Tinggi')->count(),
            'tertua' => $diajukan->map(fn ($l) => $l->waktuStatus('Diajukan'))->filter()->min(),
            'revisi' => $revisi->count(),
            'revisiTerakhir' => $revisi->map(fn ($l) => $l->waktuStatus('Revisi'))->filter()->max(),
            'terbaru' => $diajukan->sortByDesc(fn ($l) => $l->waktuStatus('Diajukan'))->take(5),
        ]);
    }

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

    public function peninjauan(Request $request)
    {
        $status = in_array($request->query('status'), ['Revisi', 'Disetujui'], true) ? $request->query('status') : 'Diajukan';
        $daftar = LaporanKonseling::berstatus($status)->with(self::RELASI_LAPORAN)
            ->orderBy($status === 'Disetujui' ? 'disetujui_pada' : 'updated_at', $status === 'Diajukan' ? 'asc' : 'desc')->paginate(20)->withQueryString();
        $jumlah = collect(['Diajukan', 'Revisi', 'Disetujui'])->mapWithKeys(fn ($s) => [$s => LaporanKonseling::berstatus($s)->count()]);

        return view('admin.peninjauan', compact('daftar', 'status', 'jumlah'));
    }

    public function tinjau(LaporanKonseling $laporan)
    {
        $riwayat = AuditLog::where('entitas', 'laporan_konseling')->where('entitas_id', $laporan->id)->whereNotNull('status_sesudah')
            ->with('pengguna')->latest('dibuat_pada')->get();

        return view('admin.tinjau', ['laporan' => $laporan, 'r' => $laporan->untukTampilan(), 'riwayat' => $riwayat]);
    }

    // FR-07: setujui (PDF tersedia untuk mahasiswa, FR-08) atau kembalikan dengan catatan revisi
    public function keputusan(Request $request, LaporanKonseling $laporan)
    {
        abort_unless($laporan->status() === 'Diajukan', 403, 'Hanya laporan berstatus Diajukan yang dapat ditinjau.');
        $setujui = $request->input('aksi') === 'setujui';
        $data = $setujui ? [] : $request->validate(['catatan_revisi' => 'required|string|max:1000'],
            ['catatan_revisi.required' => 'Catatan revisi wajib diisi jika laporan dikembalikan.']);
        $baru = $setujui ? 'Disetujui' : 'Revisi';

        DB::transaction(function () use ($laporan, $data, $setujui, $baru) {
            $laporan->update($data + ['status_laporan_id' => StatusLaporan::where('nama', $baru)->value('id')] + ($setujui ? ['disetujui_pada' => now()] : []));
            AuditLog::catat($setujui ? 'setujui_laporan' : 'kembalikan_laporan', 'laporan_konseling', $laporan->id, 'Diajukan', $baru);
        });

        return redirect()->route('admin.peninjauan')->with('status', $setujui
            ? 'Laporan disetujui. PDF hasil konseling kini tersedia untuk mahasiswa.'
            : 'Laporan dikembalikan ke konselor untuk direvisi.');
    }

    public function slot(Request $request)
    {
        $konselorList = Konselor::with('pengguna')->orderBy('id')->get();
        $minggu = Carbon::parse($request->query('minggu', now()->startOfWeek()->toDateString()))->startOfWeek();
        $slots = SlotJadwal::with('konselor.pengguna', 'registrasiAktif.mahasiswa')
            ->when($request->query('konselor'), fn ($q, $id) => $q->where('konselor_id', $id))
            ->whereBetween('mulai', [$minggu, $minggu->copy()->endOfWeek()])->orderBy('mulai')->get();
        $edit = $request->query('edit') ? SlotJadwal::doesntHave('registrasiAktif')->find($request->query('edit')) : null;
        $mingguList = collect(range(-2, 4))->mapWithKeys(function ($i) {
            $m = now()->startOfWeek()->addWeeks($i);

            return [$m->toDateString() => $m->translatedFormat('j M').' – '.$m->copy()->addDays(4)->translatedFormat('j M Y')];
        });

        return view('admin.slot', compact('konselorList', 'slots', 'minggu', 'mingguList', 'edit'));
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
        $daftar = Konselor::with('pengguna')->withCount(['slot as slot_aktif' => fn ($q) => $q->where('aktif', true)->where('mulai', '>', now())])->orderBy('id')->get();
        $edit = $request->query('edit') ? $daftar->firstWhere('id', (int) $request->query('edit')) : null;

        return view('admin.konselor', compact('daftar', 'edit'));
    }

    // FR-13: email kampus pegawai didaftarkan agar konselor bisa masuk lewat SSO; tidak ada kata sandi
    public function konselorSimpan(Request $request, ?Konselor $konselor = null)
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'regex:/@telkomuniversity\.ac\.id$/i', Rule::unique('pengguna', 'email')->ignore($konselor?->pengguna_id)],
            'nama' => 'required|string|max:100',
            'spesialisasi' => 'nullable|string|max:100',
        ], ['email.regex' => 'Harus email pegawai Telkom University (@telkomuniversity.ac.id).']);

        DB::transaction(function () use ($data, &$konselor) {
            $pengguna = $konselor?->pengguna ?? new User(['peran' => 'konselor']);
            $pengguna->fill(['nama' => $data['nama'], 'email' => strtolower($data['email'])])->save();
            $konselor ??= new Konselor(['pengguna_id' => $pengguna->id]);
            $konselor->fill(['spesialisasi' => $data['spesialisasi'] ?? null])->save();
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
        $nilai = $model::orderBy('id')->get()->each(fn ($m) => $m->dipakai = $pakai[$m->id] ?? 0);
        $edit = $bisaDiubah && $request->query('edit') ? $nilai->firstWhere('id', (int) $request->query('edit')) : null;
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
            ->latest('dibuat_pada')->latest('id')->paginate(25)->withQueryString();

        return view('admin.audit', compact('log'));
    }
}
