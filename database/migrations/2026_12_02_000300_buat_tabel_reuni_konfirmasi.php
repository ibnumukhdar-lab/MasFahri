<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Konfirmasi kehadiran Reuni Alumni & Mau'izhah Hasanah (Palangka Raya).
 * Satu baris = satu alumni/wali yang menyatakan hadir.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reuni_konfirmasi', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->unique();          // REUNI-2026-0001
            $table->string('nama', 120);
            $table->string('whatsapp', 25)->index();
            $table->string('angkatan', 12)->nullable();    // tahun lulus
            $table->unsignedTinyInteger('jumlah_orang')->default(1);
            $table->text('catatan')->nullable();
            $table->timestamp('hadir_pada')->nullable();   // check-in hari H
            $table->string('ip', 45)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reuni_konfirmasi');
    }
};
