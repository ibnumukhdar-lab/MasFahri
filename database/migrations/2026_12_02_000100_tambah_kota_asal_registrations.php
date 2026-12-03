<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kota asal pendaftar — dipakai di kartu wali (kartu wawancara orang tua).
 * Boleh dikosongkan; pendaftar bisa mengisi di formulir publik, panitia
 * bisa melengkapi lewat panel /kelola/pendaftaran-spmb.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('registrations', function (Blueprint $table) {
            $table->string('kota_asal', 100)->nullable()->after('sekolah_asal');
        });
    }

    public function down(): void
    {
        Schema::table('registrations', function (Blueprint $table) {
            $table->dropColumn('kota_asal');
        });
    }
};
