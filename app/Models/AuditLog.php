<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Hanya ditulis lewat catat(); tidak ada fitur ubah/hapus (DQ-07)
class AuditLog extends Model
{
    protected $table = 'audit_log';

    public $timestamps = false;

    protected $fillable = ['pengguna_id', 'aksi', 'entitas', 'entitas_id', 'status_sebelum', 'status_sesudah', 'dibuat_pada'];

    protected $casts = ['dibuat_pada' => 'datetime'];

    public const AKSI = [
        'registrasi' => 'Registrasi sesi', 'pembatalan' => 'Membatalkan sesi', 'buat_draf' => 'Membuat draf laporan',
        'ajukan_laporan' => 'Mengirim laporan', 'minta_hasil' => 'Meminta hasil konseling', 'kembalikan_laporan' => 'Mengembalikan laporan', 'setujui_laporan' => 'Menyetujui laporan',
        'unduh_pdf' => 'Mengunduh PDF', 'login_admin' => 'Login admin', 'kelola_slot' => 'Mengelola slot', 'kelola_konselor' => 'Mengelola konselor',
        'kelola_master' => 'Mengelola master data',
    ];

    public static function catat(string $aksi, string $entitas, ?int $id = null, ?string $sebelum = null, ?string $sesudah = null): void
    {
        static::create([
            'pengguna_id' => auth()->id(), 'aksi' => $aksi, 'entitas' => $entitas, 'entitas_id' => $id,
            'status_sebelum' => $sebelum, 'status_sesudah' => $sesudah, 'dibuat_pada' => now(),
        ]);
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pengguna_id');
    }
}
