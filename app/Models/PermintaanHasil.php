<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PermintaanHasil extends Model
{
    public $timestamps = false;

    protected $table = 'permintaan_hasil';

    protected $fillable = ['registrasi_id', 'diajukan_pada'];

    protected $casts = ['diajukan_pada' => 'datetime'];

    public function registrasi(): BelongsTo
    {
        return $this->belongsTo(Registrasi::class);
    }
}
