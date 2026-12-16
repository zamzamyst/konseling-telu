<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Registrasi extends Model
{
    protected $table = 'registrasi';

    protected $fillable = ['slot_jadwal_id', 'mahasiswa_id', 'jenis_layanan_id', 'status', 'dibatalkan_pada'];

    protected $casts = ['dibatalkan_pada' => 'datetime'];

    public function slot(): BelongsTo
    {
        return $this->belongsTo(SlotJadwal::class, 'slot_jadwal_id');
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(User::class, 'mahasiswa_id');
    }

    public function jenisLayanan(): BelongsTo
    {
        return $this->belongsTo(JenisLayanan::class);
    }

    public function laporan(): HasOne
    {
        return $this->hasOne(LaporanKonseling::class);
    }

    public function permintaanHasil(): HasOne
    {
        return $this->hasOne(PermintaanHasil::class);
    }

    // Aturan mitra: satu mahasiswa satu sesi per minggu (Senin–Minggu menurut tanggal sesi); sesi batal tidak dihitung
    public static function diMinggu(int $mahasiswaId, CarbonInterface $tanggal): ?self
    {
        return self::where('mahasiswa_id', $mahasiswaId)->where('status', 'aktif')
            ->whereHas('slot', fn ($q) => $q->whereBetween('mulai', [$tanggal->copy()->startOfWeek(), $tanggal->copy()->endOfWeek()]))
            ->with('slot.konselor.pengguna')->first();
    }

    public function keteranganMinggu(): string
    {
        return 'Anda sudah terdaftar '.$this->slot->mulai->translatedFormat('l, j M Y').' dengan '.$this->slot->konselor->pengguna->nama.'. Satu minggu hanya untuk satu sesi.';
    }

    // Aturan mitra: batal paling lambat dua hari sebelum sesi pukul 23.59 (sesi Kamis: Selasa 23.59)
    public function batasPembatalan()
    {
        return self::batasUntuk($this->slot->mulai);
    }

    public static function batasUntuk(CarbonInterface $mulai): CarbonInterface
    {
        return $mulai->copy()->startOfDay()->subDay()->subMinute();
    }

    public function bisaDibatalkan(): bool
    {
        return $this->status === 'aktif' && now()->lt($this->slot->mulai->copy()->startOfDay()->subDay());
    }

    // terjadwal | selesai | dibatalkan (untuk tampilan riwayat mahasiswa)
    // Sesi daring lewat Microsoft Teams (tautan di riwayat mahasiswa); luring memakai ruang pada slot
    public function daring(): bool
    {
        return $this->jenisLayanan?->nama === 'Daring';
    }

    public function lokasi(): string
    {
        return $this->daring() ? 'Microsoft Teams' : preg_replace('/^Onsite,\s*/', '', $this->slot->lokasi);
    }

    public function statusSesi(): string
    {
        return $this->status === 'dibatalkan' ? 'dibatalkan' : ($this->slot->mulai->isFuture() ? 'terjadwal' : 'selesai');
    }
}
