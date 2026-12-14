<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Angka untuk dashboard admin. Semua agregat: tidak ada nama/NIM mahasiswa dan tidak ada isi keluhan.
 * Rentang dihitung dari tanggal sesi (slot_jadwal.mulai).
 * shortcut: baris diambil lalu dihitung di PHP agar sama di PostgreSQL dan SQLite (tes); pindahkan ke agregat SQL bila data > puluhan ribu baris.
 */
final class Statistik
{
    // Kelompok dengan jumlah kurang dari ini digabung ke "Lainnya" agar tidak mengarah ke individu
    public const BATAS_KELOMPOK = 3;

    // Pilihan rentang: bulan ke belakang termasuk bulan berjalan; "semua" dibatasi 24 bulan
    public const RENTANG = ['3' => '3 bulan', '6' => '6 bulan', '12' => '12 bulan', 'semua' => 'Semua data'];

    /** @return array{0: Carbon, 1: Carbon} awal bulan pertama dan awal bulan sesudah bulan berjalan */
    public static function batas(string $rentang): array
    {
        $bulanIni = now()->startOfMonth();
        $akhir = $bulanIni->copy()->addMonth();
        if ($rentang === 'semua') {
            $tertua = DB::table('slot_jadwal')->min('mulai');
            $awal = $tertua ? Carbon::parse($tertua)->startOfMonth() : $bulanIni->copy();

            return [$awal->max($bulanIni->copy()->subMonths(23)), $akhir];
        }

        return [$bulanIni->copy()->subMonths((int) $rentang - 1), $akhir];
    }

    public static function hitung(Carbon $dari, Carbon $sampai): array
    {
        $kini = now();
        $dalam = fn ($q, string $kolom = 's.mulai') => $q->where($kolom, '>=', $dari)->where($kolom, '<', $sampai);

        $reg = $dalam(DB::table('registrasi as r')->join('slot_jadwal as s', 's.id', '=', 'r.slot_jadwal_id')
            ->leftJoin('laporan_konseling as l', 'l.registrasi_id', '=', 'r.id')
            ->leftJoin('kategori_keluhan as k', 'k.id', '=', 'l.kategori_keluhan_id')
            ->leftJoin('tingkat_urgensi as u', 'u.id', '=', 'l.tingkat_urgensi_id'))
            ->get(['r.slot_jadwal_id', 'r.status', 's.mulai', 'l.id as laporan_id', 'k.nama as kategori', 'u.nama as urgensi', 'u.id as urgensi_id'])
            ->map(fn ($r) => tap($r, fn ($r) => $r->mulai = Carbon::parse($r->mulai)));
        $aktif = $reg->where('status', 'aktif');
        $terlaksana = $aktif->filter(fn ($r) => $r->mulai->lte($kini));
        $laporan = $reg->whereNotNull('laporan_id');

        // Slot yang sudah lewat per konselor: terisi = punya registrasi aktif
        $terisiIds = $aktif->pluck('slot_jadwal_id')->flip();
        $konselor = $dalam(DB::table('slot_jadwal as s')->join('konselor as k', 'k.id', '=', 's.konselor_id')
            ->join('pengguna as p', 'p.id', '=', 'k.pengguna_id'))
            ->where('s.aktif', true)->where('s.mulai', '<=', $kini)->get(['s.id', 'k.id as konselor_id', 'p.nama'])
            ->groupBy('konselor_id')
            ->map(fn ($slots) => [
                'nama' => preg_replace('/,.*$/', '', $slots->first()->nama),
                'slot' => $slots->count(),
                'terisi' => $slots->filter(fn ($s) => $terisiIds->has($s->id))->count(),
            ])->sortBy('nama')->values()->all();
        $slot = array_sum(array_column($konselor, 'slot'));
        $terisi = array_sum(array_column($konselor, 'terisi'));

        $bulan = $sesi = $perLaporan = [];
        for ($t = $dari->copy(); $t->lt($sampai); $t->addMonth()) {
            $bulan[] = $t->copy();
            $sesi[] = $terlaksana->filter(fn ($r) => $r->mulai->isSameMonth($t))->count();
            $perLaporan[] = $laporan->filter(fn ($r) => $r->mulai->isSameMonth($t))->count();
        }

        $panas = [];
        foreach ($aktif as $r) {
            $panas[$r->mulai->isoWeekday()][$r->mulai->hour] = ($panas[$r->mulai->isoWeekday()][$r->mulai->hour] ?? 0) + 1;
        }

        // Laporan terkirim: punya catatan kirim di audit log
        $terkirim = DB::table('audit_log')->where('entitas', 'laporan_konseling')->where('status_sesudah', 'Diajukan')->pluck('entitas_id')->flip();

        return [
            'terlaksana' => $terlaksana->count(),
            'pembatalan' => $reg->count() > 0 ? $reg->where('status', 'dibatalkan')->count() / $reg->count() : null,
            'dibatalkan' => $reg->where('status', 'dibatalkan')->count(),
            'utilisasi' => $slot > 0 ? $terisi / $slot : null,
            'slot' => $slot,
            'terisi' => $terisi,
            'konselor' => $konselor,
            'bulan' => $bulan, 'sesi' => $sesi, 'laporan' => $perLaporan,
            'kategori' => self::gabungkanKecil($laporan->countBy('kategori')->sortDesc()->all()),
            'urgensi' => $laporan->sortBy('urgensi_id')->countBy('urgensi')->all(),
            'panas' => $panas,
            'jumlahLaporan' => $laporan->filter(fn ($r) => $terkirim->has($r->laporan_id))->count(),
        ];
    }

    /** @param array<string, int> $nilai */
    private static function gabungkanKecil(array $nilai): array
    {
        $hasil = [];
        $lainnya = 0;
        foreach ($nilai as $nama => $n) {
            $n < self::BATAS_KELOMPOK ? $lainnya += $n : $hasil[$nama] = $n;
        }
        if ($lainnya > 0) {
            $hasil['Lainnya'] = $lainnya;
        }

        return $hasil;
    }
}
