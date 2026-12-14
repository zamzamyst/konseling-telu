{{-- Templat PDF hasil konseling (FR-08). CSS sengaja sederhana (tabel, tanpa flex/grid) agar bisa dirender laravel-dompdf --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Hasil Konseling · {{ $r['mahasiswa'] }}</title>
    <style>
        @page { size: A4; margin: 18mm 18mm 22mm; }
        body { margin: 0; font-family: 'DejaVu Sans', sans-serif; font-size: 10pt; color: #1f1f1f; background: #fff; }
        .head { width: 100%; border-collapse: collapse; border-bottom: 3px solid #7a1f2b; }
        .head td { padding: 0 0 10px; vertical-align: middle; }
        .logo { width: 34px; height: 24px; padding-top: 10px; border-radius: 8px; background: #7a1f2b; color: #fff; font-weight: 700; text-align: center; line-height: 1; font-size: 11pt; }
        .brand { padding-left: 10px !important; }
        .brand b { display: block; font-size: 12pt; }
        .brand span, .muted { color: #5f6368; font-size: 9pt; }
        .doc-no { text-align: right; color: #5f6368; font-size: 9pt; }
        h1 { font-size: 18pt; margin: 18px 0 2px; }
        .sub { color: #5f6368; font-size: 10pt; margin: 0 0 16px; }
        .meta { width: 100%; border-collapse: collapse; margin-bottom: 18px; }
        .meta td { border: 1px solid #e4e4e7; padding: 8px 10px; width: 25%; vertical-align: top; }
        .meta small { display: block; color: #5f6368; font-size: 8.5pt; margin-bottom: 2px; }
        .meta b { font-size: 10pt; }
        h2 { font-size: 10.5pt; margin: 0 0 6px; color: #7a1f2b; }
        h2 span { color: #5f6368; font-weight: 400; }
        .box { background: #f4f4f5; border-radius: 6px; padding: 10px 12px; margin: 0 0 14px; line-height: 1.5; font-size: 10.5pt; }
        .confidential { border: 1px solid #e9cfd4; background: #f7ecee; color: #7a1f2b; border-radius: 6px; padding: 8px 12px; font-size: 9pt; margin-top: 18px; }
        .sign { width: 100%; margin-top: 26px; border-collapse: collapse; font-size: 9.5pt; }
        .sign td { width: 50%; vertical-align: top; }
        .foot { position: fixed; left: 0; right: 0; bottom: -12mm; border-top: 1px solid #e4e4e7; padding-top: 6px; color: #5f6368; font-size: 8pt; }
    </style>
</head>
<body>
    <div class="foot">Dibuat otomatis oleh sistem Layanan Konseling Telkom University · {{ now()->translatedFormat('j M Y') }}</div>
    <table class="head">
        <tr>
            <td style="width:34px"><div class="logo">LK</div></td>
            <td class="brand"><b>Layanan Konseling</b><span>Telkom University</span></td>
            <td class="doc-no">No. dokumen: LK/{{ $laporan->registrasi->slot->mulai->format('Y/m') }}/{{ str_pad($laporan->id, 4, '0', STR_PAD_LEFT) }}<br>Rahasia</td>
        </tr>
    </table>

    <h1>Hasil Konseling</h1>
    <p class="sub">Ringkasan sesi konseling yang disusun konselor Layanan Konseling.</p>

    <table class="meta">
        <tr>
            <td><small>Nama mahasiswa</small><b>{{ $r['mahasiswa'] }}</b></td>
            <td><small>NIM</small><b>{{ $r['nim'] }}</b></td>
            <td><small>Waktu sesi</small><b>{{ $r['waktu_sesi'] }}</b></td>
            <td><small>Lokasi</small><b>{{ $laporan->registrasi->lokasi() }}</b></td>
        </tr>
        <tr>
            <td><small>Konselor</small><b>{{ $r['konselor'] }}</b></td>
            <td><small>Jenis layanan</small><b>{{ $r['jenis_layanan'] }}</b></td>
            <td><small>Kategori keluhan</small><b>{{ $r['kategori_keluhan'] }}</b></td>
            <td><small>Tanggal laporan</small><b>{{ $r['tanggal_laporan'] }}</b></td>
        </tr>
    </table>

    <h2>Keluhan utama <span>· Subjective</span></h2>
    <div class="box">{{ $r['keluhan_utama'] }}</div>
    <h2>Hasil observasi <span>· Objective</span></h2>
    <div class="box">{{ $r['hasil_observasi'] ?: '—' }}</div>
    <h2>Rencana tindak lanjut <span>· Plan</span></h2>
    <div class="box">{{ $r['rencana_tindak_lanjut'] }}</div>

    <div class="confidential">Dokumen ini bersifat rahasia dan hanya ditujukan kepada mahasiswa yang bersangkutan. Dokumen ini bukan diagnosis klinis.</div>

    <table class="sign">
        <tr>
            <td><span class="muted">Disusun oleh</span><br><b>{{ $r['konselor'] }}</b><br><span class="muted">Konselor</span></td>
            <td><span class="muted">Diterbitkan pada {{ now()->translatedFormat('j M Y') }} oleh</span><br><b>Admin Layanan Konseling</b><br><span class="muted">Telkom University</span></td>
        </tr>
    </table>
</body>
</html>
