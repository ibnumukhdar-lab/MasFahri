<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * FOOTING GESENTA 2026 — pemungutan suara penampilan favorit.
 * Satu perangkat (sidik cookie) = satu suara.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('footing_suaras')) {
            return;
        }

        Schema::create('footing_suaras', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('penampilan');   // nomor 1..12
            $table->string('nama', 120)->nullable();     // boleh dikosongkan
            $table->string('kategori', 30)->nullable();  // orang_tua | tamu | guru | siswa
            $table->string('sidik', 64)->unique();       // penanda perangkat
            $table->string('ip', 45)->nullable();
            $table->timestamps();

            $table->index('penampilan');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('footing_suaras');
    }
};
