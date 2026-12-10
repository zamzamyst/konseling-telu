<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;

class SlotJadwal extends Model
{
    public const TAHAN_MENIT = 10; // lama slot dikunci untuk mahasiswa yang memilihnya sebelum ia konfirmasi

    protected $table = 'slot_jadwal';

    protected $fillable = ['konselor_id', 'mulai', 'selesai', 'lokasi', 'aktif'];

    protected $casts = ['mulai' => 'datetime', 'selesai' => 'datetime', 'aktif' => 'boolean', 'ditahan_oleh' => 'integer', 'ditahan_sampai' => 'datetime'];

    public function konselor(): BelongsTo
    {
        return $this->belongsTo(Konselor::class);
    }

    public function registrasi(): HasMany
    {
        return $this->hasMany(Registrasi::class);
    }

    // Status terisi tidak disimpan sebagai kolom; ditentukan dari registrasi aktif (normalisasi ERD)
    public function registrasiAktif(): HasOne
    {
        return $this->hasOne(Registrasi::class)->where('status', 'aktif');
    }

    // Kunci sementara masih berlaku dan milik mahasiswa lain
    public function ditahanOrangLain(int $userId): bool
    {
        return $this->ditahan_oleh !== null && $this->ditahan_oleh !== $userId && $this->ditahan_sampai?->isFuture();
    }

    public function ditahanOleh(int $userId): bool
    {
        return $this->ditahan_oleh === $userId && $this->ditahan_sampai?->isFuture();
    }

    /**
     * Kunci slot untuk satu mahasiswa. Satu UPDATE bersyarat sehingga atomik: dari dua permintaan bersamaan
     * hanya satu yang mengubah baris. Kunci lain milik mahasiswa itu dilepas (satu mahasiswa, satu slot ditahan).
     */
    public static function tahan(int $slotId, int $userId): bool
    {
        return DB::transaction(function () use ($slotId, $userId) {
            static::lepasMilik($userId, kecuali: $slotId);

            return static::whereKey($slotId)->where('aktif', true)->where('mulai', '>', now())
                ->whereDoesntHave('registrasiAktif')
                ->where(fn ($q) => $q->whereNull('ditahan_oleh')->orWhere('ditahan_oleh', $userId)->orWhere('ditahan_sampai', '<=', now()))
                ->update(['ditahan_oleh' => $userId, 'ditahan_sampai' => now()->addMinutes(self::TAHAN_MENIT)]) === 1;
        });
    }

    public static function lepasMilik(int $userId, ?int $kecuali = null): void
    {
        static::where('ditahan_oleh', $userId)->when($kecuali, fn ($q) => $q->whereKeyNot($kecuali))
            ->update(['ditahan_oleh' => null, 'ditahan_sampai' => null]);
    }
}
