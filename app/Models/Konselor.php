<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Konselor extends Model
{
    protected $table = 'konselor';

    protected $fillable = ['pengguna_id', 'aktif'];

    protected $casts = ['aktif' => 'boolean'];

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pengguna_id');
    }

    // Spesialisasi: kategori keluhan yang ditangani konselor; laporan memilih salah satunya
    public function kategoriKeluhan(): BelongsToMany
    {
        return $this->belongsToMany(KategoriKeluhan::class, 'konselor_kategori_keluhan')->orderBy('nama');
    }

    public function slot(): HasMany
    {
        return $this->hasMany(SlotJadwal::class);
    }
}
