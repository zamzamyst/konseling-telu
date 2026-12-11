<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\LaporanKonseling;
use App\Models\Registrasi;
use App\Models\StatusLaporan;
use App\Models\TingkatUrgensi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class KonselorController extends Controller
{
    public function jadwal(Request $request)
    {
        $sesi = $this->sesiSaya($request)->where('status', 'aktif')->with('mahasiswa', 'jenisLayanan', 'slot', 'laporan.statusLaporan')->get()
            ->sortBy(fn ($r) => $r->slot->mulai)->values();
        // Perlu tindakan konselor: belum dilaporkan, masih draf, atau dikembalikan admin (sama dengan "menunggu perbaikan konselor" di admin)
        $perlu = $sesi->filter(fn ($r) => $r->slot->mulai->isPast() && (! $r->laporan || in_array($r->laporan->status(), ['Draf', 'Revisi'], true)))->values();
        $mendatang = $sesi->filter(fn ($r) => $r->slot->mulai->isFuture())->take(10)->values();

        return view('konselor.jadwal', compact('perlu', 'mendatang'));
    }

    public function form(Request $request, Registrasi $registrasi)
    {
        $this->sesiMilikSaya($request, $registrasi);
        $laporan = $registrasi->laporan;
        if ($laporan && ! in_array($laporan->status(), ['Draf', 'Revisi'], true)) {
            return redirect()->route('konselor.laporan.lihat', $registrasi);
        }

        return view('konselor.laporan', [
            'registrasi' => $registrasi, 'laporan' => $laporan,
            'kategori' => $this->kategoriSaya($request)->pluck('nama', 'id')->all(),
            'urgensi' => TingkatUrgensi::where('aktif', true)->pluck('nama', 'id')->all(),
        ]);
    }

    // FR-05 / FR-06: simpan draf atau ajukan ke admin. Validasi mengikuti DQ-01 dan DQ-02
    public function simpan(Request $request, Registrasi $registrasi)
    {
        $this->sesiMilikSaya($request, $registrasi);
        $laporan = $registrasi->laporan;
        abort_if($laporan && ! in_array($laporan->status(), ['Draf', 'Revisi'], true), 403, 'Laporan yang sudah diajukan tidak dapat diubah.');

        $aktif = fn ($table) => Rule::exists($table, 'id')->where('aktif', true);
        $data = $request->validate([
            'tanggal_laporan' => ['required', 'date', 'after_or_equal:'.$registrasi->slot->mulai->toDateString(), 'before_or_equal:today'],
            // Kategori keluhan hanya dari spesialisasi konselor; jenis layanan ikut pilihan mahasiswa saat registrasi
            'kategori_keluhan_id' => ['required', Rule::in($this->kategoriSaya($request)->pluck('id')->all())],
            'tingkat_urgensi_id' => ['required', $aktif('tingkat_urgensi')],
            'keluhan_utama' => 'required|string|max:1000',
            'hasil_observasi' => 'nullable|string|max:1000',
            'rencana_tindak_lanjut' => 'required|string|max:1000',
        ], ['tanggal_laporan.after_or_equal' => 'Tanggal laporan tidak boleh lebih awal dari tanggal sesi.']);

        $ajukan = $request->input('aksi') === 'ajukan';
        $sebelum = $laporan?->status();
        $sesudah = $ajukan ? 'Diajukan' : ($sebelum ?? 'Draf');

        DB::transaction(function () use ($registrasi, $laporan, $data, $sebelum, $sesudah) {
            $laporan ??= new LaporanKonseling(['registrasi_id' => $registrasi->id]);
            $laporan->fill($data + ['jenis_layanan_id' => $registrasi->jenis_layanan_id, 'status_laporan_id' => StatusLaporan::where('nama', $sesudah)->value('id')])->save();
            if (! $sebelum) {
                AuditLog::catat('buat_draf', 'laporan_konseling', $laporan->id, null, 'Draf');
            }
            if ($sesudah === 'Diajukan') {
                AuditLog::catat('ajukan_laporan', 'laporan_konseling', $laporan->id, $sebelum ?? 'Draf', 'Diajukan');
            }
        });

        return $ajukan
            ? redirect()->route('konselor.riwayat')->with('status', 'Laporan diajukan ke admin untuk ditinjau.')
            : redirect()->route('konselor.laporan', $registrasi)->with('status', 'Draf tersimpan pukul '.now()->format('H.i').'.');
    }

    public function lihat(Request $request, Registrasi $registrasi)
    {
        $this->sesiMilikSaya($request, $registrasi);
        abort_unless($registrasi->laporan, 404);

        return view('konselor.laporan-lihat', ['laporan' => $registrasi->laporan, 'r' => $registrasi->laporan->untukTampilan()]);
    }

    public function riwayat(Request $request)
    {
        $semua = LaporanKonseling::whereIn('registrasi_id', $this->sesiSaya($request)->select('id'))
            ->with('registrasi.mahasiswa', 'registrasi.slot', 'kategoriKeluhan', 'tingkatUrgensi', 'statusLaporan')->latest('updated_at')->get();
        $tab = in_array($request->query('status'), ['Draf', 'Diajukan', 'Revisi', 'Disetujui'], true) ? $request->query('status') : null;
        $daftar = $tab ? $semua->filter(fn ($l) => $l->status() === $tab)->values() : $semua;
        $revisi = $semua->first(fn ($l) => $l->status() === 'Revisi');

        return view('konselor.riwayat', compact('semua', 'daftar', 'tab', 'revisi'));
    }

    private function kategoriSaya(Request $request)
    {
        return $request->user()->konselor->kategoriKeluhan()->where('aktif', true)->get();
    }

    private function sesiSaya(Request $request)
    {
        return Registrasi::whereHas('slot', fn ($q) => $q->where('konselor_id', $request->user()->konselor->id));
    }

    // Konselor hanya mengakses sesi dan laporan miliknya (PRD §12 keputusan 5)
    private function sesiMilikSaya(Request $request, Registrasi $registrasi): void
    {
        abort_unless($registrasi->slot->konselor_id === $request->user()->konselor->id && $registrasi->status === 'aktif', 404);
        abort_if($registrasi->slot->mulai->isFuture(), 403, 'Laporan baru dapat diisi setelah sesi berlangsung.');
    }
}
