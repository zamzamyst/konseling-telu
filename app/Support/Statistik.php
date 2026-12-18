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
        $reg = DB::table('registrasi as r')->join('slot_jadwal as s', 's.id', '=', 'r.slot_jadwal_id')
            ->leftJoin('laporan_konseling as l', 'l.registrasi_id', '=', 'r.id')
            ->leftJoin('kategori_keluhan as k', 'k.id', '=', 'l.kategori_keluhan_id')
            ->where('s.mulai', '>=', $dari)->where('s.mulai', '<', $sampai)
            ->get(['r.status', 's.mulai', 'l.id as laporan_id', 'k.nama as kategori'])
            ->map(fn ($r) => tap($r, fn ($r) => $r->mulai = Carbon::parse($r->mulai)));
        $terlaksana = $reg->filter(fn ($r) => $r->status === 'aktif' && $r->mulai->lte($kini));

        $bulan = $sesi = [];
        for ($t = $dari->copy(); $t->lt($sampai); $t->addMonth()) {
            $bulan[] = $t->copy();
            $sesi[] = $terlaksana->filter(fn ($r) => $r->mulai->isSameMonth($t))->count();
        }

        // Hari paling diminati: semua pendaftaran aktif (termasuk yang akan datang), Senin–Jumat
        $hari = array_fill_keys(['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'], 0);
        foreach ($reg->where('status', 'aktif') as $r) {
            $nama = array_keys($hari)[$r->mulai->isoWeekday() - 1] ?? null;
            if ($nama) {
                $hari[$nama]++;
            }
        }

        return [
            'terlaksana' => $terlaksana->count(),
            'hari' => $hari,
            'bulan' => $bulan, 'sesi' => $sesi,
            'kategori' => self::gabungkanKecil($reg->whereNotNull('laporan_id')->countBy('kategori')->sortDesc()->all()),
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
