<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\JenisLayanan;
use App\Models\Konselor;
use App\Models\LaporanKonseling;
use App\Models\Registrasi;
use App\Models\SlotJadwal;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MahasiswaController extends Controller
{
    public function beranda(Request $request)
    {
        $user = $request->user();
        $sesi = $user->registrasi()->where('status', 'aktif')
            ->whereHas('slot', fn ($q) => $q->where('mulai', '>', now()))
            ->with('slot.konselor.pengguna', 'jenisLayanan')->get()->sortBy('slot.mulai')->first();
        $hasil = LaporanKonseling::berstatus('Disetujui')->whereHas('registrasi', fn ($q) => $q->where('mahasiswa_id', $user->id))
            ->with('registrasi.slot.konselor.pengguna', 'kategoriKeluhan')->latest('disetujui_pada')->first();

        return view('mahasiswa.beranda', compact('user', 'sesi', 'hasil'));
    }

    public function registrasi(Request $request)
    {
        $konselorList = Konselor::where('aktif', true)->with('pengguna')->orderBy('id')->get();
        $layananList = JenisLayanan::where('aktif', true)->orderBy('id')->get();
        $konselor = $konselorList->firstWhere('id', (int) $request->query('konselor')) ?? $konselorList->first();
        $layanan = $layananList->firstWhere('id', (int) $request->query('layanan')) ?? $layananList->first();

        $upcoming = SlotJadwal::where('konselor_id', $konselor?->id)->where('aktif', true)->where('mulai', '>', now())
            ->with('registrasiAktif')->orderBy('mulai')->get();
        $days = $upcoming->groupBy(fn ($s) => $s->mulai->toDateString())->keys()->take(5);
        $tanggal = $days->contains($request->query('tanggal')) ? $request->query('tanggal') : $days->first();
        $slots = $upcoming->filter(fn ($s) => $s->mulai->toDateString() === $tanggal)->values();
        // Slot "dipilih" = slot yang kunci sementaranya masih milik mahasiswa ini (lihat tahan())
        $dipilih = $slots->first(fn ($s) => ! $s->registrasiAktif && $s->ditahanOleh($request->user()->id));

        $berhasil = session('berhasil') ? Registrasi::with('slot.konselor.pengguna')->find(session('berhasil')) : null;
        $modal = $berhasil ? 'berhasil' : (session('diambil') ? 'diambil' : ($dipilih && $request->boolean('konfirmasi') ? 'konfirmasi' : null));
        $query = ['konselor' => $konselor?->id, 'layanan' => $layanan?->id, 'tanggal' => $tanggal];

        return view('mahasiswa.registrasi', compact('konselorList', 'layananList', 'konselor', 'layanan', 'days', 'tanggal', 'slots', 'dipilih', 'modal', 'berhasil', 'query'));
    }

    // Reservasi sementara: memilih slot menguncinya selama SlotJadwal::TAHAN_MENIT untuk mahasiswa ini saja
    public function tahan(Request $request)
    {
        $data = $request->validate(['slot_jadwal_id' => 'required|integer']);
        $query = $request->only('konselor', 'layanan', 'tanggal');

        if (! SlotJadwal::tahan((int) $data['slot_jadwal_id'], $request->user()->id)) {
            return redirect()->route('mahasiswa.registrasi', $query)
                ->withErrors(['slot' => 'Slot ini sedang dipilih atau sudah diambil mahasiswa lain. Pilih slot lain.']);
        }

        return redirect()->route('mahasiswa.registrasi', $query + ['slot' => $data['slot_jadwal_id']]);
    }

    public function lepas(Request $request)
    {
        SlotJadwal::lepasMilik($request->user()->id);

        return redirect()->route('mahasiswa.registrasi', $request->only('konselor', 'layanan', 'tanggal'));
    }

    // FR-04 / NFR-02: cek slot dan simpan dalam satu transaksi dengan row lock; unique index uq_slot_aktif sebagai pengaman terakhir
    public function daftar(Request $request)
    {
        $data = $request->validate([
            'slot_jadwal_id' => 'required|integer|exists:slot_jadwal,id',
            'jenis_layanan_id' => 'required|integer|exists:jenis_layanan,id',
        ]);
        $back = ['konselor' => $request->input('konselor'), 'layanan' => $data['jenis_layanan_id'], 'tanggal' => $request->input('tanggal')];

        try {
            $registrasi = DB::transaction(function () use ($data, $request) {
                $slot = SlotJadwal::whereKey($data['slot_jadwal_id'])->lockForUpdate()->first();
                if (! $slot->aktif || $slot->mulai->isPast() || $slot->registrasiAktif()->exists() || $slot->ditahanOrangLain($request->user()->id)) {
                    return null;
                }
                // Mahasiswa tidak boleh punya dua sesi aktif yang waktunya bertabrakan (dengan konselor mana pun)
                $bentrok = $request->user()->registrasi()->where('status', 'aktif')
                    ->whereHas('slot', fn ($q) => $q->where('mulai', '<', $slot->selesai)->where('selesai', '>', $slot->mulai))->exists();
                if ($bentrok) {
                    return 'bentrok';
                }
                $registrasi = Registrasi::create($data + ['mahasiswa_id' => $request->user()->id, 'status' => 'aktif']);
                $slot->forceFill(['ditahan_oleh' => null, 'ditahan_sampai' => null])->save();
                AuditLog::catat('registrasi', 'registrasi', $registrasi->id, null, 'aktif');

                return $registrasi;
            });
        } catch (QueryException) {
            $registrasi = null; // registrasi bersamaan yang lolos cek ditolak oleh uq_slot_aktif
        }

        if ($registrasi === 'bentrok') {
            return redirect()->route('mahasiswa.registrasi', $back)->withErrors(['slot' => 'Anda sudah memiliki sesi lain di jam yang sama. Pilih waktu lain.']);
        }

        return redirect()->route('mahasiswa.registrasi', $back)->with($registrasi ? ['berhasil' => $registrasi->id] : ['diambil' => $data['slot_jadwal_id']]);
    }

    public function riwayat(Request $request)
    {
        $semua = $request->user()->registrasi()->with('slot.konselor.pengguna', 'jenisLayanan', 'laporan.statusLaporan')->get()
            ->sortByDesc(fn ($r) => $r->slot->mulai)->values();
        $tab = in_array($request->query('status'), ['terjadwal', 'selesai', 'dibatalkan'], true) ? $request->query('status') : null;
        $daftar = $tab ? $semua->filter(fn ($r) => $r->statusSesi() === $tab)->values() : $semua;
        $batal = $semua->first(fn ($r) => $r->id === (int) $request->query('batal') && $r->bisaDibatalkan());

        return view('mahasiswa.riwayat', compact('semua', 'daftar', 'tab', 'batal'));
    }

    public function batalkan(Request $request, Registrasi $registrasi)
    {
        abort_unless($registrasi->mahasiswa_id === $request->user()->id, 403);
        if (! $registrasi->bisaDibatalkan()) {
            return redirect()->route('mahasiswa.riwayat')->withErrors(['batal' => 'Sesi ini tidak dapat dibatalkan karena sudah melewati batas 12 jam sebelum sesi.']);
        }
        $registrasi->update(['status' => 'dibatalkan', 'dibatalkan_pada' => now()]);
        AuditLog::catat('pembatalan', 'registrasi', $registrasi->id, 'aktif', 'dibatalkan');

        return redirect()->route('mahasiswa.riwayat')->with('status', 'Sesi dibatalkan. Slot dibuka kembali untuk mahasiswa lain.');
    }

    public function hasil(Request $request, LaporanKonseling $laporan)
    {
        $this->milikSendiriDanDisetujui($request, $laporan);

        return view('mahasiswa.hasil', ['laporan' => $laporan, 'r' => $laporan->untukTampilan()]);
    }

    public function pdf(Request $request, LaporanKonseling $laporan)
    {
        $this->milikSendiriDanDisetujui($request, $laporan);
        AuditLog::catat('unduh_pdf', 'laporan_konseling', $laporan->id);

        return Pdf::loadView('pdf.hasil', ['laporan' => $laporan, 'r' => $laporan->untukTampilan()])
            ->setPaper('a4')
            ->download('hasil-konseling-'.$laporan->registrasi->mahasiswa->nim.'-'.$laporan->id.'.pdf');
    }

    // NFR-06: mahasiswa hanya melihat laporan miliknya yang sudah disetujui
    private function milikSendiriDanDisetujui(Request $request, LaporanKonseling $laporan): void
    {
        abort_unless($laporan->registrasi->mahasiswa_id === $request->user()->id && $laporan->status() === 'Disetujui', 404);
    }
}
