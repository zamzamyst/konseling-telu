<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Reservasi sementara: slot yang sedang dipilih seorang mahasiswa dikunci sampai ia konfirmasi, batal, atau waktunya habis
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('slot_jadwal', function (Blueprint $table) {
            $table->foreignId('ditahan_oleh')->nullable()->after('aktif')->constrained('pengguna')->nullOnDelete();
            $table->timestamp('ditahan_sampai')->nullable()->after('ditahan_oleh');
        });
    }

    public function down(): void
    {
        Schema::table('slot_jadwal', function (Blueprint $table) {
            $table->dropConstrainedForeignId('ditahan_oleh');
            $table->dropColumn('ditahan_sampai');
        });
    }
};
