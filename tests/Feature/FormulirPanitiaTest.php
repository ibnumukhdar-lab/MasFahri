<?php

namespace Tests\Feature;

use App\Models\Registration;
use App\Models\SpmbFormulir;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Panitia bisa melengkapi / membetulkan isian formulir pendaftar dari panel,
 * termasuk kolom baru "alamat tinggal saat ini" milik orang tua.
 */
class FormulirPanitiaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('kelola'));
        Registration::lupakanCacheJadwal();
    }

    private function panitia(string $peran = 'panitia_spmb'): User
    {
        return User::firstOrCreate(
            ['email' => 'panitia.formulir@uji.test'],
            ['name' => 'Panitia Formulir', 'password' => 'rahasia123', 'peran' => $peran, 'aktif' => true],
        );
    }

    private function pendaftar(string $nomor = 'SPMB-2027-8201'): Registration
    {
        return Registration::create([
            'nomor' => $nomor,
            'tahun_ajaran' => '2027/2028',
            'nama_siswa' => 'Rizki Formulir',
            'nama_wali' => 'Wali Formulir',
            'whatsapp' => '081200000002',
            'jenis_kelamin' => 'L',
            'sekolah_asal' => 'SMP Uji',
            'minat_program' => 'Reguler',
            'status' => 'lengkapi_formulir',
        ]);
    }

    /** @test */
    public function panitia_bisa_mengisi_formulir_termasuk_alamat_tinggal(): void
    {
        $r = $this->pendaftar();

        $this->actingAs($this->panitia())
            ->post(route('kelola.formulir.simpan', $r), [
                'nama_panggilan' => 'Rizki',
                'nisn' => '1234567890',
                'nik' => '6201010101010001',
                'alamat_ortu' => 'Jalan Setia Usaha No. 04, Sampit',
                'ayah_nama' => 'Bapak Formulir',
                'ibu_nama' => 'Ibu Formulir',
            ])
            ->assertRedirect(\App\Filament\Resources\Registrations\RegistrationResource::getUrl('kelengkapan', ['record' => $r]).'#ubah-formulir')
            ->assertSessionHas('sukses');

        $formulir = SpmbFormulir::where('registration_id', $r->id)->first();

        $this->assertNotNull($formulir);
        $this->assertSame('Jalan Setia Usaha No. 04, Sampit', $formulir->alamat_ortu);
        $this->assertSame('Bapak Formulir', $formulir->ayah_nama);
        $this->assertSame('1234567890', $formulir->nisn);
        $this->assertNotNull($formulir->disimpan_pada);
    }

    /** @test */
    public function isian_yang_sudah_ada_tidak_hilang_saat_panitia_menyimpan_sebagian(): void
    {
        $r = $this->pendaftar('SPMB-2027-8202');
        SpmbFormulir::create(['registration_id' => $r->id, 'nik' => '6201010101010002', 'ibu_nama' => 'Ibu Lama']);

        $this->actingAs($this->panitia())->post(route('kelola.formulir.simpan', $r), [
            'alamat_ortu' => 'Jl. Baru 10',
        ]);

        $formulir = $r->fresh()->formulir;
        $this->assertSame('6201010101010002', $formulir->nik);
        $this->assertSame('Ibu Lama', $formulir->ibu_nama);
        $this->assertSame('Jl. Baru 10', $formulir->alamat_ortu);
    }

    /** @test */
    public function halaman_kelengkapan_memuat_form_isian_dan_kolom_alamat_ortu(): void
    {
        $r = $this->pendaftar('SPMB-2027-8203');

        $this->actingAs($this->panitia())
            ->get('/kelola/pendaftaran-spmb/'.$r->id.'/kelengkapan')
            ->assertOk()
            ->assertSee('Lengkapi / betulkan isian formulir')
            ->assertSee('Alamat tinggal orang tua/wali')
            ->assertSee('name="alamat_ortu"', false);
    }

    /** @test */
    public function formulir_pendaftar_kini_punya_kolom_alamat_tinggal_saat_ini(): void
    {
        $r = $this->pendaftar('SPMB-2027-8205');
        $r->update(['status' => 'lengkapi_formulir']);

        $this->withSession(['spmb_pendaftar_id' => $r->id])
            ->get('/spmb/dasbor')
            ->assertOk()
            ->assertSee('Alamat tinggal saat ini (orang tua / wali)')
            ->assertSee('name="alamat_ortu"', false);
    }

    /** @test */
    public function pengguna_tanpa_akses_panel_tidak_bisa_menyimpan(): void
    {
        $r = $this->pendaftar('SPMB-2027-8204');
        $guru = User::create([
            'name' => 'Guru Biasa', 'email' => 'guru.formulir@uji.test',
            'password' => 'rahasia123', 'peran' => 'guru', 'aktif' => true,
        ]);

        $this->actingAs($guru)->post(route('kelola.formulir.simpan', $r), ['alamat_ortu' => 'X'])->assertForbidden();
        $this->assertNull($r->fresh()->formulir);
    }
}
