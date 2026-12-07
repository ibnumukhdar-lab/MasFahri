<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Jejak petugas pada formulir pendaftaran: siapa panitia yang mengisi/membetulkan
 * dan apakah formulir diserahkan oleh pendaftar sendiri atau dibantu panitia.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('spmb_formulir', function (Blueprint $table): void {
            $table->unsignedBigInteger('petugas_id')->nullable()->after('terkirim_pada');
            $table->string('petugas_nama', 120)->nullable()->after('petugas_id');
            $table->dateTime('petugas_pada')->nullable()->after('petugas_nama');
            $table->string('diserahkan_oleh', 20)->nullable()->after('petugas_pada');
        });
    }

    public function down(): void
    {
        Schema::table('spmb_formulir', function (Blueprint $table): void {
            $table->dropColumn(['petugas_id', 'petugas_nama', 'petugas_pada', 'diserahkan_oleh']);
        });
    }
};
