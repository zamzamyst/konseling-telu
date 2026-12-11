<?php

namespace Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_row_counts_match_report_table_iv7(): void
    {
        $expected = [
            'pengguna' => 307, 'konselor' => 5, 'slot_jadwal' => 200, 'registrasi' => 152, 'laporan_konseling' => 89,
            'audit_log' => 438, 'jenis_layanan' => 2, 'kategori_keluhan' => 19, 'konselor_kategori_keluhan' => 19, 'tingkat_urgensi' => 3, 'status_laporan' => 4,
        ];
        foreach ($expected as $table => $count) {
            $this->assertSame($count, DB::table($table)->count(), $table);
        }
        $this->assertSame(['admin' => 2, 'konselor' => 5, 'mahasiswa' => 300], DB::table('pengguna')->groupBy('peran')->orderBy('peran')->pluck(DB::raw('count(*)'), 'peran')->map(fn ($n) => (int) $n)->all());
        $this->assertSame(['aktif' => 140, 'dibatalkan' => 12], DB::table('registrasi')->groupBy('status')->orderBy('status')->pluck(DB::raw('count(*)'), 'status')->map(fn ($n) => (int) $n)->all());
        $this->assertEquals(
            ['Diajukan' => 19, 'Disetujui' => 54, 'Draf' => 9, 'Revisi' => 7],
            DB::table('laporan_konseling')->join('status_laporan', 'status_laporan.id', '=', 'status_laporan_id')
                ->groupBy('status_laporan.nama')->orderBy('status_laporan.nama')->pluck(DB::raw('count(*)'), 'status_laporan.nama')->map(fn ($n) => (int) $n)->all()
        );
    }

    public function test_data_quality_rules_hold(): void
    {
        // DQ-04: tidak ada slot dengan lebih dari satu registrasi aktif
        $this->assertSame(0, DB::table('registrasi')->where('status', 'aktif')->groupBy('slot_jadwal_id')->havingRaw('count(*) > 1')->count());
        // DQ-02: tanggal laporan tidak mendahului tanggal sesi; laporan hanya untuk sesi sebelum 27 Nov 2026
        foreach (DB::table('laporan_konseling as l')->join('registrasi as r', 'r.id', '=', 'l.registrasi_id')
            ->join('slot_jadwal as s', 's.id', '=', 'r.slot_jadwal_id')->get(['l.tanggal_laporan', 's.mulai', 'r.status']) as $row) {
            $this->assertGreaterThanOrEqual(substr($row->mulai, 0, 10), $row->tanggal_laporan);
            $this->assertLessThan('2026-11-27', substr($row->mulai, 0, 10));
            $this->assertSame('aktif', $row->status);
        }
        // DQ-03: NIM 10 digit angka
        foreach (DB::table('pengguna')->where('peran', 'mahasiswa')->pluck('nim') as $nim) {
            $this->assertMatchesRegularExpression('/^\d{10}$/', $nim);
        }
        // Hanya admin yang punya kata sandi
        $this->assertSame(2, DB::table('pengguna')->whereNotNull('password')->where('peran', 'admin')->count());
        $this->assertSame(0, DB::table('pengguna')->whereNotNull('password')->where('peran', '!=', 'admin')->count());
        $this->assertTrue(Hash::check('password', DB::table('pengguna')->where('email', 'admin.konseling@telkomuniversity.ac.id')->value('password')));
    }

    // Konsistensi lintas tabel yang dilihat bersama oleh view admin, konselor, dan mahasiswa
    public function test_cross_table_consistency(): void
    {
        $q = fn ($sql) => DB::select($sql);
        // status laporan = status terakhir di audit_log
        $this->assertSame([], $q("select l.id from laporan_konseling l join status_laporan s on s.id=l.status_laporan_id
            where s.nama <> (select a.status_sesudah from audit_log a where a.entitas='laporan_konseling' and a.entitas_id=l.id and a.status_sesudah is not null order by a.dibuat_pada desc, a.id desc limit 1)"));
        // pelaku draf/ajukan = konselor pemilik sesi; setujui/kembalikan = admin; registrasi/pembatalan/unduh = mahasiswa pemilik
        $this->assertSame([], $q("select a.id from audit_log a join laporan_konseling l on l.id=a.entitas_id and a.entitas='laporan_konseling'
            join registrasi r on r.id=l.registrasi_id join slot_jadwal sj on sj.id=r.slot_jadwal_id join konselor k on k.id=sj.konselor_id
            where a.aksi in ('buat_draf','ajukan_laporan') and a.pengguna_id<>k.pengguna_id"));
        $this->assertSame([], $q("select a.id from audit_log a join pengguna p on p.id=a.pengguna_id where a.aksi in ('setujui_laporan','kembalikan_laporan') and p.peran<>'admin'"));
        $this->assertSame([], $q("select a.id from audit_log a join registrasi r on r.id=a.entitas_id and a.entitas='registrasi' where a.pengguna_id<>r.mahasiswa_id"));
        $this->assertSame([], $q("select a.id from audit_log a join laporan_konseling l on l.id=a.entitas_id and a.entitas='laporan_konseling' join registrasi r on r.id=l.registrasi_id
            where a.aksi='unduh_pdf' and (a.pengguna_id<>r.mahasiswa_id or a.dibuat_pada<l.disetujui_pada)"));
        // satu mahasiswa tidak punya dua sesi aktif yang bertabrakan
        $this->assertSame([], $q("select r1.id from registrasi r1 join slot_jadwal s1 on s1.id=r1.slot_jadwal_id
            join registrasi r2 on r2.mahasiswa_id=r1.mahasiswa_id and r2.id>r1.id and r2.status='aktif' join slot_jadwal s2 on s2.id=r2.slot_jadwal_id
            where r1.status='aktif' and s1.mulai<s2.selesai and s2.mulai<s1.selesai"));
        // urutan waktu: daftar < sesi <= draf; disetujui_pada hanya untuk status Disetujui; Revisi selalu punya catatan
        $this->assertSame([], $q("select l.id from laporan_konseling l join registrasi r on r.id=l.registrasi_id join slot_jadwal sj on sj.id=r.slot_jadwal_id
            join status_laporan s on s.id=l.status_laporan_id
            where r.created_at>=sj.mulai or l.created_at<sj.mulai or (s.nama='Disetujui') <> (l.disetujui_pada is not null) or (s.nama='Revisi' and l.catatan_revisi is null)"));
    }

    public function test_unique_index_rejects_second_active_registration(): void
    {
        $taken = DB::table('registrasi')->where('status', 'aktif')->first();
        $this->expectException(QueryException::class);
        DB::table('registrasi')->insert(['slot_jadwal_id' => $taken->slot_jadwal_id, 'mahasiswa_id' => $taken->mahasiswa_id, 'jenis_layanan_id' => $taken->jenis_layanan_id, 'status' => 'aktif']);
    }
}
