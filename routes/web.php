<?php

use App\Http\Controllers\AlumniCeritaController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DisplayController;
use App\Http\Controllers\FormulirPanitiaController;
use App\Http\Controllers\KelulusanController;
use App\Http\Controllers\KartuPesertaController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\ReuniAlumniController;
use App\Http\Controllers\SpmbController;
use App\Http\Controllers\TemplateController;
use Illuminate\Support\Facades\Route;

// ---------- area pendaftar SPMB (login nomor + WA) ----------
require __DIR__ . '/spmb-pendaftar.php';

// ---------- halaman utama ----------
Route::get('/', [PublicController::class, 'beranda'])->name('beranda');
Route::get('/berita', [PublicController::class, 'berita'])->name('berita');
Route::get('/berita/{post:slug}', [PublicController::class, 'beritaShow'])->name('berita.show');
Route::get('/galeri', [PublicController::class, 'galeri'])->name('galeri');
Route::get('/toolsguru', [PublicController::class, 'toolsguru'])->name('toolsguru');
Route::get('/akreditasi', [PublicController::class, 'akreditasi'])->name('akreditasi');
Route::get('/ekskul', [PublicController::class, 'ekskul'])->name('ekskul');
Route::get('/ekskul/{ekskul:slug}', [PublicController::class, 'ekskulShow'])->name('ekskul.show');
Route::get('/sitemap.xml', [PublicController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [PublicController::class, 'robots']);

// ---------- UNDANGAN GESENTA 2026 (tautan pribadi per tamu) ----------
// Bentuk yang dipakai di tautan share: /undangan/gesenta:nama-tamu
// Bentuk kedua tetap dilayani:        /undangan/gesenta/nama-tamu
Route::get('/undangan/gesenta/{nama}', [\App\Http\Controllers\UndanganController::class, 'tampil'])->name('undangan.tampil');
Route::post('/undangan/gesenta/{nama}', [\App\Http\Controllers\UndanganController::class, 'rsvp'])->middleware('throttle:20,1')->name('undangan.rsvp');
Route::get('/undangan/{kode}', [\App\Http\Controllers\UndanganController::class, 'tampilKode'])
    ->where('kode', 'gesenta:.*')->name('undangan.kode');
Route::post('/undangan/{kode}', [\App\Http\Controllers\UndanganController::class, 'rsvpKode'])
    ->where('kode', 'gesenta:.*')->middleware('throttle:20,1')->name('undangan.kode.rsvp');

// ---------- FOOTING GESENTA 2026 (voting penampilan favorit) ----------
Route::get('/footing', [\App\Http\Controllers\FootingController::class, 'index'])->name('footing.index');
Route::post('/footing', [\App\Http\Controllers\FootingController::class, 'simpan'])->middleware('throttle:15,1')->name('footing.simpan');
Route::get('/footing/hasil', [\App\Http\Controllers\FootingController::class, 'hasil'])->name('footing.hasil');
Route::get('/footing/data', [\App\Http\Controllers\FootingController::class, 'data'])->name('footing.data');

// Ikhtisar konfirmasi (khusus pengelola panel) — CSV & cetak.
Route::middleware('auth')->group(function () {
    Route::get('/kelola/ikhtisar-undangan/ekspor', [\App\Http\Controllers\IkhtisarUndanganController::class, 'ekspor'])->name('undangan.ikhtisar.ekspor');
    Route::get('/kelola/ikhtisar-undangan/cetak', [\App\Http\Controllers\IkhtisarUndanganController::class, 'cetak'])->name('undangan.ikhtisar.cetak');
});

// ---------- SPMB ----------
Route::get('/spmb', [SpmbController::class, 'index'])->name('spmb');
Route::post('/spmb', [SpmbController::class, 'simpan'])->middleware('throttle:10,1')->name('spmb.simpan');
Route::get('/spmb/status', [SpmbController::class, 'status'])->name('spmb.status');

// ---------- kelulusan ----------
Route::get('/pengumuman-kelulusan', [KelulusanController::class, 'index'])->name('kelulusan');
Route::get('/pengumuman-kelulusan/cek', [KelulusanController::class, 'cek'])->name('kelulusan.cek');

// ---------- alumni & akun ----------
// Direktori alumni lama sudah dilebur ke Cerita Alumni (27 Nov 2026).
Route::get('/alumni', fn () => redirect()->route('alumni.cerita', [], 301))->name('alumni');
Route::get('/login', [AuthController::class, 'form'])->middleware('guest')->name('login');
Route::post('/login', [AuthController::class, 'masuk'])->middleware('throttle:8,1')->name('login.proses');
Route::post('/logout', [AuthController::class, 'keluar'])->middleware('auth')->name('logout');
Route::get('/profil', [AuthController::class, 'profil'])->middleware('auth')->name('profil');

// ---------- template unduhan untuk admin ----------
Route::get('/template/kelulusan.csv', [TemplateController::class, 'kelulusan'])
    ->middleware('auth')->name('template.kelulusan');

// ---------- panitia melengkapi isian formulir pendaftar ----------
Route::post('/kelola/pendaftaran-spmb/{registration}/formulir', [FormulirPanitiaController::class, 'simpan'])
    ->middleware('auth')->name('kelola.formulir.simpan');

// ---------- kartu peserta tes SPMB versi panitia (siap cetak) ----------
// Panitia membantu pendaftar yang tidak bisa mencetak sendiri / lupa membawa kartu.
Route::middleware('auth')->group(function () {
    Route::get('/kartu-peserta', [KartuPesertaController::class, 'banyak'])->name('kartu-peserta.banyak');
    Route::get('/kartu-peserta/{registration}', [KartuPesertaController::class, 'cetak'])->name('kartu-peserta.cetak');
});

// ---------- display TV (layar informasi sekolah) ----------
Route::get('/display', [DisplayController::class, 'index'])->name('display');

// ---------- cerita alumni (form publik tanpa akun) ----------
Route::get('/alumni-cerita', [AlumniCeritaController::class, 'index'])->name('alumni.cerita');
Route::get('/alumni-cerita/isi', [AlumniCeritaController::class, 'form'])->name('alumni.cerita.form');
Route::post('/alumni-cerita', [AlumniCeritaController::class, 'simpan'])->name('alumni.cerita.simpan')->middleware('throttle:6,1');
Route::get('/alumni-cerita/sukses/{token}', [AlumniCeritaController::class, 'sukses'])->name('alumni.cerita.sukses');
Route::get('/alumni-cerita/{slug}', [AlumniCeritaController::class, 'show'])->name('alumni.cerita.show');

    Route::get('/alumni-cerita/sunting/{token}', [AlumniCeritaController::class, 'sunting'])->name('alumni.cerita.sunting');
Route::post('/alumni-cerita/sunting/{token}', [AlumniCeritaController::class, 'perbarui'])->name('alumni.cerita.perbarui');
// ---------- konfirmasi kehadiran reuni alumni ----------
Route::get('/reuni-alumni', [ReuniAlumniController::class, 'index'])->name('reuni.index');
Route::post('/reuni-alumni', [ReuniAlumniController::class, 'simpan'])->middleware('throttle:10,1')->name('reuni.simpan');
Route::get('/reuni-alumni/{kode}/kalender.ics', [ReuniAlumniController::class, 'kalender'])->name('reuni.kalender');
Route::get('/reuni-alumni/{kode}', [ReuniAlumniController::class, 'kartu'])->name('reuni.kartu');
Route::get('/kelola/reuni-alumni/unduh.csv', [ReuniAlumniController::class, 'csv'])->middleware('auth')->name('reuni.csv');

// ---------- alamat lama WordPress: dialihkan permanen (301) ----------
foreach (config('smaita.alihkan', []) as $lama => $tujuan) {
    Route::permanentRedirect('/' . $lama, $tujuan);
}

// ---------- halaman statis (paling akhir, agar tidak menelan rute lain) ----------
Route::get('/{slug}', [PublicController::class, 'halaman'])->name('halaman');
