<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Alamat tinggal orang tua/wali saat ini — melengkapi formulir pendaftaran
 * (sebelumnya hanya ada alamat siswa: jalan, kelurahan, kecamatan).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('spmb_formulir', function (Blueprint $table) {
            $table->text('alamat_ortu')->nullable()->after('kecamatan');
        });
    }

    public function down(): void
    {
        Schema::table('spmb_formulir', function (Blueprint $table) {
            $table->dropColumn('alamat_ortu');
        });
    }
};
