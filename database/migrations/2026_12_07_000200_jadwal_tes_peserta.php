<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Hari tes yang DITETAPKAN panitia untuk seorang pendaftar.
 *
 * Dibuat 7 Des 2026 (arahan Fahri): peserta yang sudah masuk daftar tes boleh
 * dipindah ke hari tes tertentu oleh panitia. Bila kolom ini kosong, peserta
 * otomatis mengikuti hari tes akademik terdekat (perilaku lama).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('registrations', function (Blueprint $table): void {
            $table->unsignedBigInteger('jadwal_tes_id')->nullable()->after('keputusan_oleh');
        });
    }

    public function down(): void
    {
        Schema::table('registrations', function (Blueprint $table): void {
            $table->dropColumn('jadwal_tes_id');
        });
    }
};
