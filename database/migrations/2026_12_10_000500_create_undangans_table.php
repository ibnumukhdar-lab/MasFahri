<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * UNDANGAN GESENTA 2026 (10 Des 2026)
 * Data tamu undangan + tautan pribadi yang dibagikan lewat WhatsApp.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('undangans')) {
            return;
        }

        Schema::create('undangans', function (Blueprint $table) {
            $table->id();
            $table->string('nama_tamu');
            $table->string('slug')->unique();          // dipakai di /undangan/gesenta:<slug>
            $table->string('keterangan')->nullable();  // mis. "Orang Tua/Wali dari Ahmad Fauzan"
            $table->string('kategori', 40)->nullable();// Orang Tua/Wali, Guru, Tamu Undangan, ...
            $table->string('wa', 30)->nullable();      // nomor WhatsApp untuk tombol kirim
            $table->unsignedTinyInteger('jumlah_orang')->default(2);
            $table->string('status_hadir', 12)->default('belum'); // belum | hadir | tidak
            $table->unsignedTinyInteger('jumlah_hadir')->nullable();
            $table->text('pesan')->nullable();
            $table->unsignedInteger('dibuka')->default(0);
            $table->timestamp('dibuka_pada')->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->index(['aktif', 'nama_tamu']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('undangans');
    }
};
