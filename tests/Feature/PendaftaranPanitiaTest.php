<?php

namespace Tests\Feature;

use App\Filament\Resources\Registrations\Pages\EditRegistration;
use App\Filament\Resources\Registrations\Pages\ListRegistrations;
use App\Filament\Resources\Registrations\RegistrationResource;
use App\Models\Registration;
use App\Models\SpmbFormulir;
use App\Models\User;
use App\Support\PesanWa;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Fitur bantu panitia di halaman Pendaftaran SPMB:
 * popup WhatsApp (nomor & pesan bisa dibetulkan), edit data oleh panitia,
 * dan halaman cek kelengkapan formulir.
 */
class PendaftaranPanitiaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('kelola'));
    }

    private function panitia(): User
    {
        return User::create([
            'name' => 'Panitia Uji',
            'email' => 'panitia@uji.test',
            'password' => 'rahasia123',
            'peran' => 'panitia_spmb',
            'aktif' => true,
        ]);
    }

    private function pendaftar(array $tambahan = []): Registration
    {
        return Registration::create(array_merge([
            'nomor' => 'SPMB-2027-0001',
            'tahun_ajaran' => '2027/2028',
            'nama_siswa' => 'Siswa Uji',
            'nama_wali' => 'Wali Uji',
            'whatsapp' => '081234567890',
            'minat_program' => 'Jalur Reguler',
            'jenis_kelamin' => 'Perempuan',
            'status' => 'lengkapi_formulir',
        ], $tambahan));
    }

    /** @test */
    public function nomor_wa_dinormalkan_dan_tautan_wa_me_valid(): void
    {
        $this->assertSame('6281234567890', PesanWa::normalisasi('0812-3456-7890'));
        $this->assertSame('6281234567890', PesanWa::normalisasi('+62 812 3456 7890'));
        $this->assertSame('6281234567890', PesanWa::normalisasi('81234567890'));
        $this->assertSame('6281234567890', PesanWa::normalisasi('62081234567890'));
        $this->assertTrue(PesanWa::valid('08123456789'));       // 11 angka → 628xxx (10 digit setelah 62)
        $this->assertFalse(PesanWa::valid('12345'));
        $this->assertStringStartsWith('https://wa.me/628123456789?text=', PesanWa::tautan('08123456789', 'halo'));
    }

    /** @test */
    public function aksi_kirim_wa_menolak_nomor_salah(): void
    {
        $this->actingAs($this->panitia());
        $r = $this->pendaftar();

        Livewire::test(ListRegistrations::class)
            ->callTableAction('kirim_wa', $r, data: [
                'nomor_tujuan' => '123',
                'pesan' => 'Uji pesan',
                'perbaiki_nomor' => true,
            ])
            ->assertHasTableActionErrors(['nomor_tujuan']);

        // Nomor pendaftar TIDAK berubah karena nomor tujuannya tidak valid.
        $this->assertSame('081234567890', $r->fresh()->whatsapp);
    }

    /** @test */
    public function aksi_kirim_wa_bisa_membetulkan_nomor_pendaftar(): void
    {
        $this->actingAs($this->panitia());
        $r = $this->pendaftar();

        Livewire::test(ListRegistrations::class)
            ->callTableAction('kirim_wa', $r, data: [
                'nomor_tujuan' => '0812-9999-8888',
                'pesan' => 'Pesan uji',
                'perbaiki_nomor' => true,
            ])
            ->assertHasNoTableActionErrors();

        $this->assertSame('6281299998888', $r->fresh()->whatsapp);
    }

    /** @test */
    public function panitia_bisa_mengubah_data_pendaftar(): void
    {
        $this->actingAs($this->panitia());
        $r = $this->pendaftar();

        Livewire::test(EditRegistration::class, ['record' => $r->getRouteKey()])
            ->fillForm(['nama_siswa' => 'Nama Dibetulkan', 'nama_wali' => 'Wali Baru'])
            ->call('save')
            ->assertHasNoFormErrors();

        $baru = $r->fresh();
        $this->assertSame('Nama Dibetulkan', $baru->nama_siswa);
        $this->assertSame('Wali Baru', $baru->nama_wali);
    }

    /** @test */
    public function status_tidak_boleh_ke_tes_sebelum_formulir_diserahkan(): void
    {
        $this->actingAs($this->panitia());
        $r = $this->pendaftar();

        Livewire::test(EditRegistration::class, ['record' => $r->getRouteKey()])
            ->fillForm(['status' => 'tes'])
            ->call('save');

        $this->assertSame('lengkapi_formulir', $r->fresh()->status);
    }

    /** @test */
    public function halaman_kelengkapan_menampilkan_progres_dan_kolom_kosong(): void
    {
        $this->actingAs($this->panitia());
        $r = $this->pendaftar();

        SpmbFormulir::create([
            'registration_id' => $r->id,
            'nama_panggilan' => 'Uji',
            'nik' => '1234567890123456',
            'ibu_nama' => 'Ibu Uji',
        ]);

        $url = RegistrationResource::getUrl('kelengkapan', ['record' => $r]);

        $this->get($url)
            ->assertOk()
            ->assertSee('Kelengkapan data')
            ->assertSee('Formulir 3 dari 26 kolom terisi')
            ->assertSee('12%')
            ->assertSee('Pekerjaan ayah');
    }

    /** @test */
    public function tabel_menampilkan_kolom_kelengkapan_yang_bisa_diklik(): void
    {
        $this->actingAs($this->panitia());
        $r = $this->pendaftar();

        SpmbFormulir::create([
            'registration_id' => $r->id,
            'nama_panggilan' => 'Uji',
            'nik' => '1234567890123456',
            'ibu_nama' => 'Ibu Uji',
        ]);

        Livewire::test(ListRegistrations::class)
            ->assertSee('3/26 · 12%')
            ->assertSee(RegistrationResource::getUrl('kelengkapan', ['record' => $r]));
    }
}
