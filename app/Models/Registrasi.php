<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Registrasi extends Model
{
    public const BATAS_PEMBATALAN_JAM = 12; // keputusan sementara (PRD §12): batal paling lambat 12 jam sebelum sesi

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

    public function batasPembatalan()
    {
        return $this->slot->mulai->copy()->subHours(self::BATAS_PEMBATALAN_JAM);
    }

    public function bisaDibatalkan(): bool
    {
        return $this->status === 'aktif' && now()->lt($this->batasPembatalan());
    }

    // terjadwal | selesai | dibatalkan (untuk tampilan riwayat mahasiswa)
    // Sesi daring tidak memakai ruang konseling; tautan pertemuan dikirim konselor
    public function lokasi(): string
    {
        return $this->jenisLayanan?->nama === 'Daring' ? 'Daring (tautan dari konselor)' : $this->slot->lokasi;
    }

    public function statusSesi(): string
    {
        return $this->status === 'dibatalkan' ? 'dibatalkan' : ($this->slot->mulai->isFuture() ? 'terjadwal' : 'selesai');
    }
}
