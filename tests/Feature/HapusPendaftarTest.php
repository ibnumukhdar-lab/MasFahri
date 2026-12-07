<?php

namespace Tests\Feature;

use App\Filament\Resources\Registrations\Pages\ListRegistrations;
use App\Filament\Resources\Registrations\Pages\ViewRegistration;
use App\Models\Registration;
use App\Models\SpmbBiodata;
use App\Models\SpmbFormulir;
use App\Models\SpmbNilaiQuran;
use App\Models\SpmbPaketSoal;
use App\Models\SpmbUjian;
use App\Models\SpmbWawancara;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Hapus data pendaftar (isian ganda / spam) dari panel.
 *
 * Spam harus benar-benar hilang dari daftar — bukan diberi status "ditolak" —
 * supaya rekap tahapan tidak tercampur. Penghapusan dikonfirmasi dengan mengetik
 * nomor pendaftaran, dan seluruh data disalin dulu ke arsip JSON di server.
 */
class HapusPendaftarTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('kelola'));
        Registration::lupakanCacheJadwal();

        Storage::fake('media');
        Storage::fake('local');
    }

    private function panitia(): User
    {
        return User::create([
            'name' => 'Panitia Hapus',
            'email' => 'panitia.hapus@uji.test',
            'password' => 'rahasia123',
            'peran' => 'panitia_spmb',
            'aktif' => true,
        ]);
    }

    /** Pendaftar lengkap dengan formulir, biodata, ujian, nilai BTQ, wawancara, dan 3 berkas media. */
    private function pendaftarLengkap(string $nomor = 'SPMB-2027-8401'): Registration
    {
        $r = Registration::create([
            'nomor' => $nomor,
            'tahun_ajaran' => '2027/2028',
            'nama_siswa' => 'Spam Berulang',
            'nama_wali' => 'Wali Spam',
            'whatsapp' => '081200008401',
            'jenis_kelamin' => 'L',
            'sekolah_asal' => 'SMP Uji',
            'minat_program' => 'Reguler',
            'status' => 'baru',
            'bukti_transfer' => 'spmb-bukti/'.$nomor.'.jpg',
        ]);

        Storage::disk('media')->put('spmb-bukti/'.$nomor.'.jpg', 'bukti');
        Storage::disk('media')->put('spmb-formulir/'.$nomor.'.jpg', 'foto');
        Storage::disk('media')->put('spmb-biodata/'.$nomor.'.jpg', 'biodata');

        SpmbFormulir::create([
            'registration_id' => $r->id,
            'nama_panggilan' => 'Spam',
            'foto_latar_merah' => 'spmb-formulir/'.$nomor.'.jpg',
            'disimpan_pada' => now(),
        ]);

        SpmbBiodata::create([
            'registration_id' => $r->id,
            'nik' => '6201010101018401',
            'foto' => 'spmb-biodata/'.$nomor.'.jpg',
        ]);

        $paket = SpmbPaketSoal::firstOrCreate(
            ['judul' => 'Paket Uji Hapus'],
            ['durasi_menit' => 60, 'aktif' => true, 'wajib' => true],
        );

        SpmbUjian::create([
            'registration_id' => $r->id,
            'paket_id' => $paket->id,
            'status' => 'selesai',
            'skor' => 70,
            'jawaban' => '{}',
            'mulai_pada' => now()->subHour(),
            'selesai_pada' => now(),
        ]);

        SpmbNilaiQuran::create(['registration_id' => $r->id, 'nilai_baca' => 80, 'nilai_tulis' => 80]);
        SpmbWawancara::create(['registration_id' => $r->id, 'nilai_minat' => 80, 'nilai_bakat' => 80]);

        return $r;
    }

    /** @test */
    public function daftar_menampilkan_aksi_hapus_data(): void
    {
        $this->pendaftarLengkap();

        $this->actingAs($this->panitia())
            ->get('/kelola/pendaftaran-spmb')
            ->assertOk()
            ->assertSee('Hapus data pendaftar');
    }

    /** @test */
    public function konfirmasi_nomor_salah_ditolak_dan_data_tetap_ada(): void
    {
        $r = $this->pendaftarLengkap();

        $this->actingAs($this->panitia());

        Livewire::test(ViewRegistration::class, ['record' => $r->id])
            ->callAction('hapus_pendaftar', data: ['konfirmasi' => 'SPMB-2027-9999'])
            ->assertHasErrors(['data.konfirmasi']);

        $this->assertDatabaseHas('registrations', ['nomor' => 'SPMB-2027-8401']);
        $this->assertSame(1, SpmbFormulir::where('registration_id', $r->id)->count());
    }

    /** @test */
    public function hapus_menghapus_data_relasi_berkas_dan_menyimpan_arsip(): void
    {
        $r = $this->pendaftarLengkap('SPMB-2027-8402');
        $this->actingAs($this->panitia());

        Livewire::test(ViewRegistration::class, ['record' => $r->id])
            ->callAction('hapus_pendaftar', data: ['konfirmasi' => 'SPMB-2027-8402']);

        $this->assertDatabaseMissing('registrations', ['id' => $r->id]);
        $this->assertSame(0, SpmbFormulir::where('registration_id', $r->id)->count());
        $this->assertSame(0, SpmbBiodata::where('registration_id', $r->id)->count());
        $this->assertSame(0, SpmbUjian::where('registration_id', $r->id)->count());
        $this->assertSame(0, SpmbNilaiQuran::where('registration_id', $r->id)->count());
        $this->assertSame(0, SpmbWawancara::where('registration_id', $r->id)->count());

        Storage::disk('media')->assertMissing('spmb-bukti/SPMB-2027-8402.jpg');
        Storage::disk('media')->assertMissing('spmb-formulir/SPMB-2027-8402.jpg');
        Storage::disk('media')->assertMissing('spmb-biodata/SPMB-2027-8402.jpg');

        $arsip = Storage::disk('local')->files('hapus-pendaftar');
        $this->assertCount(1, $arsip);

        $isi = json_decode(Storage::disk('local')->get($arsip[0]), true);
        $this->assertSame('SPMB-2027-8402', $isi['registrasi']['nomor']);
        $this->assertSame('Spam', $isi['formulir']['nama_panggilan']);
        $this->assertSame('Panitia Hapus', $isi['dihapus_oleh']['nama']);
    }

    /** @test */
    public function hapus_massal_butuh_kata_konfirmasi_dan_menghapus_semua_terpilih(): void
    {
        $a = $this->pendaftarLengkap('SPMB-2027-8403');
        $b = $this->pendaftarLengkap('SPMB-2027-8404');
        $this->actingAs($this->panitia());

        Livewire::test(ListRegistrations::class)
            ->callTableBulkAction('hapus_terpilih', [$a->id, $b->id], data: ['konfirmasi' => 'YA'])
            ->assertHasErrors();

        $this->assertSame(2, Registration::count());

        Livewire::test(ListRegistrations::class)
            ->callTableBulkAction('hapus_terpilih', [$a->id, $b->id], data: ['konfirmasi' => 'HAPUS']);

        $this->assertSame(0, Registration::count());
        $this->assertCount(2, Storage::disk('local')->files('hapus-pendaftar'));
    }

    /** @test */
    public function pendaftar_lain_tidak_ikut_terhapus(): void
    {
        $spam = $this->pendaftarLengkap('SPMB-2027-8405');
        $asli = $this->pendaftarLengkap('SPMB-2027-8406');
        $this->actingAs($this->panitia());

        Livewire::test(ViewRegistration::class, ['record' => $spam->id])
            ->callAction('hapus_pendaftar', data: ['konfirmasi' => 'SPMB-2027-8405']);

        $this->assertSame(1, Registration::count());
        $this->assertDatabaseHas('registrations', ['nomor' => 'SPMB-2027-8406']);
        $this->assertSame(1, SpmbFormulir::where('registration_id', $asli->id)->count());
        Storage::disk('media')->assertExists('spmb-formulir/SPMB-2027-8406.jpg');
    }
}
