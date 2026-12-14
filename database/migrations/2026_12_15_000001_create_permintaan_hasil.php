<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Mahasiswa tidak mengunduh hasil sendiri: ia mengajukan permintaan, admin mengunduh PDF lalu mengirimnya di luar sistem
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permintaan_hasil', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registrasi_id')->unique()->constrained('registrasi')->cascadeOnDelete();
            $table->timestamp('diajukan_pada');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('permintaan_hasil');
    }
};
