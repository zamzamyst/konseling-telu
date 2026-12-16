<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\JenisLayanan;
use App\Models\Konselor;
use App\Models\Registrasi;
use App\Models\SlotJadwal;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class MahasiswaController extends Controller
{
    public function beranda(Request $request)
    {
        $user = $request->user();
        $sesi = $user->registrasi()->where('status', 'aktif')
            ->whereHas('slot', fn ($q) => $q->where('mulai', '>', now()))
            ->with('slot.konselor.pengguna', 'jenisLayanan')->get()->sortBy('slot.mulai')->first();

        return view('mahasiswa.beranda', compact('user', 'sesi'));
    }

    public function registrasi(Request $request)
    {
        $konselorList = Konselor::where('aktif', true)->with('pengguna', 'kategoriKeluhan')->orderBy('id')->get();
        $layananList = JenisLayanan::where('aktif', true)->orderBy('id')->get();
        $konselor = $konselorList->firstWhere('id', (int) $request->query('konselor')) ?? $konselorList->first();
        $layanan = $layananList->firstWhere('id', (int) $request->query('layanan')) ?? $layananList->first();

        $upcoming = SlotJadwal::where('konselor_id', $konselor?->id)->where('aktif', true)->where('mulai', '>', now())
            ->with('registrasiAktif')->orderBy('mulai')->get();
        // Sesi mahasiswa mulai minggu ini: tanggalnya ditandai, hari lain di minggu itu dikunci (satu sesi per minggu)
        $sesiSaya = $request->user()->registrasi()->where('status', 'aktif')->with('slot.konselor.pengguna')
            ->whereHas('slot', fn ($q) => $q->where('mulai', '>=', now()->startOfWeek()))->get()
            ->sortBy(fn ($r) => $r->slot->mulai)->values();
        $tanggalSaya = $sesiSaya->map(fn ($r) => $r->slot->mulai->toDateString());
        $mingguTerisi = $sesiSaya->map(fn ($r) => $r->slot->mulai->format('o-W'));
        $days = $upcoming->map(fn ($s) => $s->mulai->toDateString())
            ->merge($tanggalSaya->filter(fn ($d) => $d >= now()->toDateString()))->unique()
            ->reject(fn ($d) => Carbon::parse($d)->isWeekend())->sort()->values(); // kalender hanya Senin–Jumat
        $bebas = $days->reject(fn ($d) => $mingguTerisi->contains(Carbon::parse($d)->format('o-W')))->values();
        $tanggal = $bebas->contains($request->query('tanggal')) ? $request->query('tanggal') : $bebas->first();
        $slots = $upcoming->filter(fn ($s) => $s->mulai->toDateString() === $tanggal)->values();
        // Slot "dipilih" = slot yang kunci sementaranya masih milik mahasiswa ini (lihat tahan())
        $dipilih = $slots->first(fn ($s) => ! $s->registrasiAktif && $s->ditahanOleh($request->user()->id));

        $berhasil = session('berhasil') ? Registrasi::with('slot.konselor.pengguna')->find(session('berhasil')) : null;
        $modal = $berhasil ? 'berhasil' : (session('diambil') ? 'diambil' : ($dipilih && $request->boolean('konfirmasi') ? 'konfirmasi' : null));
        $query = ['konselor' => $konselor?->id, 'layanan' => $layanan?->id, 'tanggal' => $tanggal];

        return view('mahasiswa.registrasi', compact('konselorList', 'layananList', 'konselor', 'layanan', 'days', 'bebas', 'tanggalSaya', 'sesiSaya', 'tanggal', 'slots', 'dipilih', 'modal', 'berhasil', 'query'));
    }

    // Reservasi sementara: memilih slot menguncinya selama SlotJadwal::TAHAN_MENIT untuk mahasiswa ini saja
    public function tahan(Request $request)
    {
        $data = $request->validate(['slot_jadwal_id' => 'required|integer']);
        $query = $request->only('konselor', 'layanan', 'tanggal');

        $mulai = SlotJadwal::find($data['slot_jadwal_id'])?->mulai;
        if ($mulai && $sesi = Registrasi::diMinggu($request->user()->id, $mulai)) {
            return redirect()->route('mahasiswa.registrasi', $query)->withErrors(['slot' => $sesi->keteranganMinggu()]);
        }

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
                // Kunci baris mahasiswa agar dua pendaftaran bersamaan tidak sama-sama lolos cek satu sesi per minggu
                User::whereKey($request->user()->id)->lockForUpdate()->first();
                $slot = SlotJadwal::whereKey($data['slot_jadwal_id'])->lockForUpdate()->first();
                if (! $slot->aktif || $slot->mulai->isPast() || $slot->registrasiAktif()->exists() || $slot->ditahanOrangLain($request->user()->id)) {
                    return null;
                }
                if ($sesi = Registrasi::diMinggu($request->user()->id, $slot->mulai)) {
                    return $sesi;
                }
                $registrasi = Registrasi::create($data + ['mahasiswa_id' => $request->user()->id, 'status' => 'aktif']);
                $slot->forceFill(['ditahan_oleh' => null, 'ditahan_sampai' => null])->save();
                AuditLog::catat('registrasi', 'registrasi', $registrasi->id, null, 'aktif');

                return $registrasi;
            });
        } catch (QueryException) {
            $registrasi = null; // registrasi bersamaan yang lolos cek ditolak oleh uq_slot_aktif
        }

        if ($registrasi && ! $registrasi->wasRecentlyCreated) {
            return redirect()->route('mahasiswa.registrasi', $back)->withErrors(['slot' => $registrasi->keteranganMinggu()]);
        }

        return redirect()->route('mahasiswa.registrasi', $back)->with($registrasi ? ['berhasil' => $registrasi->id] : ['diambil' => $data['slot_jadwal_id']]);
    }

    public function riwayat(Request $request)
    {
        $semua = $request->user()->registrasi()->with('slot.konselor.pengguna', 'jenisLayanan', 'permintaanHasil', 'laporan.statusLaporan')->get()
            ->sortByDesc(fn ($r) => $r->slot->mulai)->values();
        $tab = in_array($request->query('status'), ['selesai', 'dibatalkan'], true) ? $request->query('status') : 'terjadwal';
        $daftar = $semua->filter(fn ($r) => $r->statusSesi() === $tab)->halaman();
        $batal = $semua->first(fn ($r) => $r->id === (int) $request->query('batal') && $r->bisaDibatalkan());

        return view('mahasiswa.riwayat', compact('semua', 'daftar', 'tab', 'batal'));
    }

    public function batalkan(Request $request, Registrasi $registrasi)
    {
        abort_unless($registrasi->mahasiswa_id === $request->user()->id, 403);
        if (! $registrasi->bisaDibatalkan()) {
            return redirect()->route('mahasiswa.riwayat')->withErrors(['batal' => 'Sesi ini tidak dapat dibatalkan karena sudah melewati batas pembatalan.']);
        }
        $registrasi->update(['status' => 'dibatalkan', 'dibatalkan_pada' => now()]);
        AuditLog::catat('pembatalan', 'registrasi', $registrasi->id, 'aktif', 'dibatalkan');

        return redirect()->route('mahasiswa.riwayat')->with('status', 'Sesi dibatalkan. Slot dibuka kembali untuk mahasiswa lain.');
    }

    // Rincian registrasi milik sendiri (tanpa isi laporan)
    public function sesi(Request $request, Registrasi $registrasi)
    {
        abort_unless($registrasi->mahasiswa_id === $request->user()->id, 404);

        return view('mahasiswa.sesi', ['sesi' => $registrasi]);
    }

    // Simulasi ruang rapat daring untuk sesi daring yang masih terjadwal
    public function rapat(Request $request, Registrasi $registrasi)
    {
        abort_unless($registrasi->mahasiswa_id === $request->user()->id && $registrasi->daring() && $registrasi->statusSesi() === 'terjadwal', 404);

        return view('mahasiswa.rapat', ['sesi' => $registrasi]);
    }

    // Mahasiswa tidak melihat isi laporan; ia hanya meminta admin mengirimkan hasilnya
    public function mintaHasil(Request $request, Registrasi $registrasi)
    {
        // Permintaan baru bisa diajukan setelah konselor mengirim laporan sesi ini
        abort_unless($registrasi->mahasiswa_id === $request->user()->id && $registrasi->statusSesi() === 'selesai' && $registrasi->laporan?->terkirim(), 403);
        if ($registrasi->permintaanHasil()->firstOrCreate([], ['diajukan_pada' => now()])->wasRecentlyCreated) {
            AuditLog::catat('minta_hasil', 'registrasi', $registrasi->id);
        }

        return redirect()->route('mahasiswa.riwayat', ['status' => 'selesai'])->with('status', 'Permintaan terkirim. Admin Layanan Konseling akan menghubungi Anda.');
    }
}
