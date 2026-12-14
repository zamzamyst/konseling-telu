<?php

namespace App\Models;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LaporanKonseling extends Model
{
    protected $table = 'laporan_konseling';

    protected $fillable = [
        'registrasi_id', 'jenis_layanan_id', 'kategori_keluhan_id', 'tingkat_urgensi_id', 'status_laporan_id',
        'keluhan_utama', 'hasil_observasi', 'rencana_tindak_lanjut', 'tanggal_laporan', 'catatan_revisi', 'disetujui_pada',
    ];

    protected $casts = ['tanggal_laporan' => 'date', 'disetujui_pada' => 'datetime'];

    public function registrasi(): BelongsTo
    {
        return $this->belongsTo(Registrasi::class);
    }

    public function jenisLayanan(): BelongsTo
    {
        return $this->belongsTo(JenisLayanan::class);
    }

    public function kategoriKeluhan(): BelongsTo
    {
        return $this->belongsTo(KategoriKeluhan::class);
    }

    public function tingkatUrgensi(): BelongsTo
    {
        return $this->belongsTo(TingkatUrgensi::class);
    }

    public function statusLaporan(): BelongsTo
    {
        return $this->belongsTo(StatusLaporan::class);
    }

    public function status(): string
    {
        return $this->statusLaporan->nama;
    }

    // Tanpa peninjauan admin: setiap laporan yang bukan draf dianggap terkirim (termasuk status lama Revisi/Disetujui)
    public function terkirim(): bool
    {
        return $this->status() !== 'Draf';
    }

    public function scopeSudahDikirim($query)
    {
        return $query->whereHas('statusLaporan', fn ($q) => $q->where('nama', '!=', 'Draf'));
    }

    // Riwayat status dari audit_log: satu-satunya sumber waktu kirim (updated_at ikut berubah saat draf disimpan)
    public function riwayatStatus(): HasMany
    {
        return $this->hasMany(AuditLog::class, 'entitas_id')->where('entitas', 'laporan_konseling')->whereNotNull('status_sesudah');
    }

    public function waktuStatus(string $status)
    {
        return $this->riwayatStatus->where('status_sesudah', $status)->sortByDesc('dibuat_pada')->first()?->dibuat_pada;
    }

    public function scopeBerstatus($query, string ...$status)
    {
        return $query->whereHas('statusLaporan', fn ($q) => $q->whereIn('nama', $status));
    }

    // Data yang dipakai komponen tampilan (x-report-fields, PDF)
    // Unduhan PDF hasil konseling (FR-08); hanya admin, dicatat di audit log
    public function unduhPdf()
    {
        return $this->buatPdf()->download($this->namaPdf());
    }

    public function buatPdf()
    {
        AuditLog::catat('unduh_pdf', 'laporan_konseling', $this->id);

        // Subset font: tanpa ini tiap PDF ~800 KB dan ZIP melewati batas respons Vercel (4,5 MB)
        return Pdf::loadView('pdf.hasil', ['laporan' => $this, 'r' => $this->untukTampilan()])->setPaper('a4')->setOption('isFontSubsettingEnabled', true);
    }

    public function namaPdf(): string
    {
        return 'hasil-konseling-'.$this->registrasi->mahasiswa->nim.'-'.$this->id.'.pdf';
    }

    public function untukTampilan(): array
    {
        $r = $this->registrasi;

        return [
            'mahasiswa' => $r->mahasiswa->nama, 'nim' => $r->mahasiswa->nim, 'konselor' => $r->slot->konselor->pengguna->nama,
            'waktu_sesi' => $r->slot->mulai->translatedFormat('l, j M Y · H.i').'–'.$r->slot->selesai->format('H.i'),
            'tanggal_laporan' => $this->tanggal_laporan->translatedFormat('j M Y'),
            'tanggal_kirim' => $this->waktuStatus('Diajukan')?->translatedFormat('j M Y'),
            'jenis_layanan' => $this->jenisLayanan->nama, 'kategori_keluhan' => $this->kategoriKeluhan->nama,
            'tingkat_urgensi' => $this->tingkatUrgensi->nama, 'status' => $this->terkirim() ? 'Diajukan' : 'Draf',
            'keluhan_utama' => $this->keluhan_utama, 'hasil_observasi' => $this->hasil_observasi, 'rencana_tindak_lanjut' => $this->rencana_tindak_lanjut,
        ];
    }
}
