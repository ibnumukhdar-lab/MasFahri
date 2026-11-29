<?php

namespace Tests\Feature;

use App\Filament\Resources\SpmbWawancaras\Pages\CreateSpmbWawancara;
use App\Filament\Resources\SpmbWawancaras\Pages\EditSpmbWawancara;
use App\Filament\Resources\SpmbWawancaras\Pages\ListSpmbWawancaras;
use App\Filament\Resources\SpmbWawancaras\SpmbWawancaraResource;
use App\Models\Registration;
use App\Models\SpmbWawancara;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Wawancara minat & bakat dengan alur yang sama seperti Nilai BTQ:
 * masukkan nomor pendaftaran dulu, lalu dibuka halaman penilaian siswa itu.
 */
class WawancaraTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create([
            'name' => 'Guru Penguji',
            'email' => 'penguji.wawancara@uji.test',
            'password' => 'rahasia123',
            'peran' => 'panitia_spmb',
            'aktif' => true,
        ]);
    }

    private function pendaftar(string $nomor = 'SPMB-2027-0011'): Registration
    {
        return Registration::create([
            'nomor' => $nomor,
            'tahun_ajaran' => '2027/2028',
            'nama_wali' => 'Wali Uji',
            'nama_siswa' => 'Siswa Wawancara',
            'jenis_kelamin' => 'Perempuan',
            'status' => 'tes',
        ]);
    }

    public function test_tombol_input_wawancara_membuka_halaman_penilaian_siswa(): void
    {
        $this->actingAs($this->admin());
        Filament::setCurrentPanel(Filament::getPanel('kelola'));

        $reg = $this->pendaftar('SPMB-2027-0011');

        Livewire::test(ListSpmbWawancaras::class)
            ->callAction('inputWawancara', data: ['nomor' => '2027-11'])
            ->assertHasNoActionErrors()
            ->assertRedirect(SpmbWawancaraResource::getUrl('edit', [
                'record' => SpmbWawancara::where('registration_id', $reg->id)->value('id'),
            ]));

        $this->assertDatabaseHas('spmb_wawancara', ['registration_id' => $reg->id]);
    }

    public function test_halaman_create_meminta_nomor_lalu_membuka_penilaian(): void
    {
        $this->actingAs($this->admin());
        Filament::setCurrentPanel(Filament::getPanel('kelola'));

        $reg = $this->pendaftar('SPMB-2027-0012');

        Livewire::test(CreateSpmbWawancara::class)
            ->fillForm(['nomor_cari' => 'SPMB-2027-0012'])
            ->call('create')
            ->assertHasNoFormErrors();

        $baris = SpmbWawancara::where('registration_id', $reg->id)->first();
        $this->assertNotNull($baris, 'baris wawancara tidak dibuat');
        $this->assertSame('Guru Penguji', $baris->penilai);
        $this->assertNotNull($baris->tanggal);
    }

    public function test_nomor_salah_ditolak_dengan_pesan_indonesia(): void
    {
        $this->actingAs($this->admin());
        Filament::setCurrentPanel(Filament::getPanel('kelola'));

        Livewire::test(CreateSpmbWawancara::class)
            ->fillForm(['nomor_cari' => 'SPMB-2027-9999'])
            ->call('create')
            ->assertHasFormErrors(['nomor_cari']);

        $this->assertSame(0, SpmbWawancara::count());
    }

    public function test_nomor_sama_tidak_menggandakan_baris(): void
    {
        $this->actingAs($this->admin());
        Filament::setCurrentPanel(Filament::getPanel('kelola'));

        $reg = $this->pendaftar('SPMB-2027-0013');

        foreach (['SPMB-2027-0013', '2027-13'] as $nomor) {
            Livewire::test(CreateSpmbWawancara::class)
                ->fillForm(['nomor_cari' => $nomor])
                ->call('create');
        }

        $this->assertSame(1, SpmbWawancara::where('registration_id', $reg->id)->count());
    }

    public function test_halaman_penilaian_menampilkan_kartu_dan_menyimpan(): void
    {
        $this->actingAs($this->admin());
        Filament::setCurrentPanel(Filament::getPanel('kelola'));

        $reg = $this->pendaftar('SPMB-2027-0014');
        $wawancara = SpmbWawancara::create(['registration_id' => $reg->id, 'penilai' => 'Guru Penguji']);

        Livewire::test(EditSpmbWawancara::class, ['record' => $wawancara->getKey()])
            ->assertOk()
            ->assertSee($reg->nomor)
            ->assertSee($reg->nama_siswa)
            ->assertSee('Wawancara')
            ->fillForm([
                'nilai_minat' => 90,
                'nilai_bakat' => 80,
                'nilai_komunikasi' => 70,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $segar = $wawancara->fresh();
        $this->assertSame(90, (int) $segar->nilai_minat);
        $this->assertSame(80, $segar->skor_wawancara);
        $this->assertTrue($segar->lengkap);
    }

    public function test_tabel_hanya_kolom_penting(): void
    {
        $this->actingAs($this->admin());
        Filament::setCurrentPanel(Filament::getPanel('kelola'));

        $this->pendaftar('SPMB-2027-0015');

        Livewire::test(ListSpmbWawancaras::class)
            ->assertOk()
            ->assertSee('Pendaftar')
            ->assertSee('Nilai')
            ->assertSee('Penguji')
            ->assertSee('Input wawancara');
    }

    public function test_nama_penguji_otomatis_mengikuti_akun_yang_menyimpan(): void
    {
        $this->actingAs($this->admin());
        Filament::setCurrentPanel(Filament::getPanel('kelola'));

        $reg = $this->pendaftar('SPMB-2027-0022');
        $wawancara = SpmbWawancara::create(['registration_id' => $reg->id, 'penilai' => 'Nama Lama']);

        Livewire::test(EditSpmbWawancara::class, ['record' => $wawancara->getKey()])
            ->assertSee('Otomatis mengikuti akun')
            ->fillForm(['nilai_minat' => 75])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Guru Penguji', $wawancara->fresh()->penilai);
    }

    public function test_halaman_create_menyimpan_nama_penguji_dari_akun(): void
    {
        $this->actingAs($this->admin());
        Filament::setCurrentPanel(Filament::getPanel('kelola'));

        $reg = $this->pendaftar('SPMB-2027-0023');

        Livewire::test(CreateSpmbWawancara::class)
            ->fillForm(['nomor_cari' => 'SPMB-2027-0023'])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame('Guru Penguji', SpmbWawancara::where('registration_id', $reg->id)->value('penilai'));
    }
}
