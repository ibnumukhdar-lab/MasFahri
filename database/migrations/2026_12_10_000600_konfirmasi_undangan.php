<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * KONFIRMASI KEHADIRAN BANYAK ORANG (10 Des 2026)
 * =====================================================================
 * Undangan "umum" (mis. satu tautan untuk semua guru) diisi banyak orang,
 * jadi konfirmasi disimpan per orang di tabel sendiri — bukan lagi satu
 * kolom status pada baris undangan.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('undangans', 'umum')) {
            Schema::table('undangans', function (Blueprint $table) {
                $table->boolean('umum')->default(false);
            });
        }

        if (! Schema::hasTable('undangan_konfirmasis')) {
            Schema::create('undangan_konfirmasis', function (Blueprint $table) {
                $table->id();
                $table->foreignId('undangan_id');
                $table->string('nama');
                $table->string('unit', 40)->nullable();   // KB/TK/SD/SMP Arafah — hanya tautan umum
                $table->string('status_hadir', 12)->default('hadir');
                $table->unsignedTinyInteger('jumlah_hadir')->nullable();
                $table->text('pesan')->nullable();
                $table->string('ip', 45)->nullable();
                $table->timestamps();

                $table->index(['undangan_id', 'status_hadir']);
                $table->index(['undangan_id', 'nama']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('undangan_konfirmasis');

        if (Schema::hasColumn('undangans', 'umum')) {
            Schema::table('undangans', function (Blueprint $table) {
                $table->dropColumn('umum');
            });
        }
    }
};
