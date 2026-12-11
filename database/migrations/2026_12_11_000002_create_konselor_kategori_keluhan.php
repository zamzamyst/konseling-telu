<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Spesialisasi konselor = kategori keluhan yang ia tangani (banyak ke banyak), menggantikan kolom teks konselor.spesialisasi
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('konselor_kategori_keluhan', function (Blueprint $table) {
            $table->foreignId('konselor_id')->constrained('konselor')->cascadeOnDelete();
            $table->foreignId('kategori_keluhan_id')->constrained('kategori_keluhan');
            $table->primary(['konselor_id', 'kategori_keluhan_id']);
        });

        // Teks lama "Pribadi, Emosional" dipindah ke pivot bila namanya cocok dengan kategori yang ada
        $kategori = DB::table('kategori_keluhan')->pluck('id', 'nama');
        foreach (DB::table('konselor')->whereNotNull('spesialisasi')->get(['id', 'spesialisasi']) as $k) {
            foreach (array_map('trim', explode(',', $k->spesialisasi)) as $nama) {
                if (isset($kategori[$nama])) {
                    DB::table('konselor_kategori_keluhan')->insertOrIgnore(['konselor_id' => $k->id, 'kategori_keluhan_id' => $kategori[$nama]]);
                }
            }
        }

        Schema::table('konselor', fn (Blueprint $table) => $table->dropColumn('spesialisasi'));
    }

    public function down(): void
    {
        Schema::table('konselor', fn (Blueprint $table) => $table->string('spesialisasi')->nullable());
        foreach (DB::table('konselor')->pluck('id') as $id) {
            $nama = DB::table('konselor_kategori_keluhan as p')->join('kategori_keluhan as k', 'k.id', '=', 'p.kategori_keluhan_id')
                ->where('p.konselor_id', $id)->orderBy('k.nama')->pluck('k.nama')->join(', ');
            DB::table('konselor')->where('id', $id)->update(['spesialisasi' => $nama ?: null]);
        }
        Schema::dropIfExists('konselor_kategori_keluhan');
    }
};
