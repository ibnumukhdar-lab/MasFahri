<?php

namespace Tests\Feature;

use App\Filament\Resources\Registrations\RegistrationResource;
use App\Models\Registration;
use App\Models\SpmbFormulir;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Panitia boleh MENGISI dan MENYERAHKAN formulir pendaftaran atas nama wali
 * (banyak wali gagap teknologi): dua tombol — "Simpan draf" dan "Simpan & serahkan".
 * Serahkan oleh panitia = formulir final, status pindah ke Tahap tes, kode tes terbit,
 * biodata ikut disinkronkan, dan jejak petugasnya tercatat.
 */
class FormulirPanitiaSerahkanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('kelola'));
        Registration::lupakanCacheJadwal();
        Storage::fake('media');
    }

    private function panitia(string $peran = 'panitia_spmb'): User
    {
        return User::create([
            'name' => 'Bu Rina Panitia',
            'email' => 'panitia.serahkan@uji.test',
            'password' => 'rahasia123',
            'peran' => $peran,
            'aktif' => true,
        ]);
    }

    private function pendaftar(string $nomor = 'SPMB-2027-8301', string $status = 'lengkapi_formulir'): Registration
    {
        return Registration::create([
            'nomor' => $nomor,
            'tahun_ajaran' => '2027/2028',
            'nama_siswa' => 'Aisyah Serahkan',
            'nama_wali' => 'Bapak Serahkan',
            'whatsapp' => '081298765432',
            'jenis_kelamin' => 'P',
            'sekolah_asal' => 'SMP Uji',
            'minat_program' => 'Reguler',
            'status' => $status,
        ]);
    }

    /** 25 kolom formulir terisi lengkap. */
    private function isianLengkap(): array
    {
        return [
            'nama_panggilan' => 'Aisyah',
            'nisn' => '1234567890',
            'nik' => '6201010101010003',
            'tempat_lahir' => 'Sampit',
            'tanggal_lahir' => '2011-04-12',
            'golongan_darah' => 'O',
            'suku_bangsa' => 'Dayak',
            'anak_ke' => 2,
            'dari_bersaudara' => 3,
            'alamat_jalan' => 'Jalan Haji Umar No. 7',
            'kelurahan' => 'Ketapang',
            'kecamatan' => 'Mentawa Baru',
            'alamat_ortu' => 'Jalan Haji Umar No. 7, Sampit',
            'ayah_nama' => 'Bapak Serahkan',
            'ayah_ttl' => 'Sampit, 1 Januari 1980',
            'ayah_pendidikan' => 'SMA',
            'ayah_pekerjaan' => 'Pedagang',
            'ayah_penghasilan' => '2-5jt',
            'ayah_telepon' => '081298765432',
            'ibu_nama' => 'Ibu Serahkan',
            'ibu_ttl' => 'Sampit, 2 Februari 1983',
            'ibu_pendidikan' => 'SMA',
            'ibu_pekerjaan' => 'Ibu rumah tangga',
            'ibu_penghasilan' => '<2jt',
            'ibu_telepon' => '081298765433',
        ];
    }

    /** @test */
    public function simpan_draf_mencatat_petugas_tanpa_mengubah_status(): void
    {
        $r = $this->pendaftar();
        $panitia = $this->panitia();

        $this->actingAs($panitia)
            ->post(route('kelola.formulir.simpan', $r), [
                'aksi' => 'simpan',
                'nama_panggilan' => 'Aisyah',
                'alamat_ortu' => 'Jalan Haji Umar No. 7',
            ])
            ->assertRedirect(RegistrationResource::getUrl('kelengkapan', ['record' => $r]).'#ubah-formulir')
            ->assertSessionHas('sukses');

        $formulir = $r->fresh()->formulir;

        $this->assertSame('Aisyah', $formulir->nama_panggilan);
        $this->assertSame($panitia->id, $formulir->petugas_id);
        $this->assertSame('Bu Rina Panitia', $formulir->petugas_nama);
        $this->assertNotNull($formulir->petugas_pada);
        $this->assertNull($formulir->terkirim_pada);
        $this->assertSame('lengkapi_formulir', $r->fresh()->status);
    }

    /** @test */
    public function serahkan_dengan_isian_kurang_ditolak_dan_tidak_mengubah_status(): void
    {
        $r = $this->pendaftar();

        $this->actingAs($this->panitia())
            ->from(RegistrationResource::getUrl('kelengkapan', ['record' => $r]))
            ->post(route('kelola.formulir.simpan', $r), [
                'aksi' => 'serahkan',
                'nama_panggilan' => 'Aisyah',
            ])
            ->assertSessionHasErrors(['nisn', 'ayah_nama', 'ibu_nama']);

        $formulir = $r->fresh()->formulir;

        $this->assertNull($formulir?->terkirim_pada);
        $this->assertSame('lengkapi_formulir', $r->fresh()->status);
    }

    /** @test */
    public function serahkan_lengkap_menaikkan_ke_tahap_tes_menerbitkan_kode_dan_menyinkron_biodata(): void
    {
        $r = $this->pendaftar();
        $panitia = $this->panitia();

        $this->actingAs($panitia)
            ->post(route('kelola.formulir.simpan', $r), array_merge($this->isianLengkap(), [
                'aksi' => 'serahkan',
                'foto' => UploadedFile::fake()->image('aisyah.jpg', 300, 400),
            ]))
            ->assertRedirect(RegistrationResource::getUrl('kelengkapan', ['record' => $r]).'#ubah-formulir')
            ->assertSessionHas('sukses');

        $r = $r->fresh();
        $formulir = $r->formulir;

        $this->assertSame('tes', $r->status);
        $this->assertNotEmpty($r->kode_tes);
        $this->assertNotNull($formulir->terkirim_pada);
        $this->assertSame('panitia', $formulir->diserahkan_oleh);
        $this->assertTrue($formulir->diserahkan_panitia);
        $this->assertSame('Bu Rina Panitia', $formulir->petugas_nama);
        $this->assertNotNull($formulir->foto_latar_merah);
        Storage::disk('media')->assertExists($formulir->foto_latar_merah);

        // Biodata ikut terisi supaya kartu tes & dasbor membaca angka yang sama.
        $biodata = $r->biodata;
        $this->assertNotNull($biodata);
        $this->assertSame('6201010101010003', $biodata->nik);
        $this->assertSame('Jalan Haji Umar No. 7, Kel. Ketapang, Kec. Mentawa Baru', $biodata->alamat);
        $this->assertSame('Bapak Serahkan', $biodata->nama_ayah);
        $this->assertSame(2, $biodata->anak_ke);
    }

    /** @test */
    public function serahkan_tidak_menurunkan_status_yang_sudah_lebih_maju(): void
    {
        $r = $this->pendaftar('SPMB-2027-8302', 'diterima');
        SpmbFormulir::create(array_merge($this->isianLengkap(), [
            'registration_id' => $r->id,
            'foto_latar_merah' => 'spmb-formulir/lama.jpg',
            'terkirim_pada' => now()->subDay(),
        ]));

        $this->actingAs($this->panitia())
            ->post(route('kelola.formulir.simpan', $r), array_merge($this->isianLengkap(), [
                'aksi' => 'serahkan',
                'ayah_pekerjaan' => 'Guru',
            ]))
            ->assertSessionHas('sukses');

        $this->assertSame('diterima', $r->fresh()->status);
        $this->assertSame('Guru', $r->fresh()->formulir->ayah_pekerjaan);
    }

    /** @test */
    public function halaman_kelengkapan_menampilkan_dua_tombol_dan_jejak_petugas(): void
    {
        $r = $this->pendaftar();
        $panitia = $this->panitia();

        SpmbFormulir::create([
            'registration_id' => $r->id,
            'nama_panggilan' => 'Aisyah',
            'disimpan_pada' => now(),
            'petugas_id' => $panitia->id,
            'petugas_nama' => 'Bu Rina Panitia',
            'petugas_pada' => now(),
        ]);

        $this->actingAs($panitia)
            ->get(RegistrationResource::getUrl('kelengkapan', ['record' => $r]))
            ->assertOk()
            ->assertSee('Simpan draf')
            ->assertSee('Simpan &amp; serahkan', false)
            ->assertSee('name="aksi" value="serahkan"', false)
            ->assertSee('Terakhir diisi panitia')
            ->assertSee('Bu Rina Panitia');
    }

    /** @test */
    public function tombol_isi_lengkapi_data_muncul_selama_formulir_belum_diserahkan(): void
    {
        $r = $this->pendaftar();
        $panitia = $this->panitia();

        $this->actingAs($panitia)
            ->get(RegistrationResource::getUrl('index'))
            ->assertOk()
            ->assertSee('Isi / lengkapi data siswa');

        SpmbFormulir::create([
            'registration_id' => $r->id,
            'terkirim_pada' => now(),
            'diserahkan_oleh' => 'pendaftar',
        ]);

        $this->actingAs($panitia)
            ->get(RegistrationResource::getUrl('index'))
            ->assertOk()
            ->assertDontSee('Isi / lengkapi data siswa');
    }

    /** @test */
    public function pengguna_tanpa_akses_panel_tidak_bisa_menyerahkan(): void
    {
        $r = $this->pendaftar();
        $guru = User::create([
            'name' => 'Guru Biasa', 'email' => 'guru.serahkan@uji.test',
            'password' => 'rahasia123', 'peran' => 'guru', 'aktif' => true,
        ]);

        $this->actingAs($guru)
            ->post(route('kelola.formulir.simpan', $r), array_merge($this->isianLengkap(), ['aksi' => 'serahkan']))
            ->assertForbidden();

        $this->assertSame('lengkapi_formulir', $r->fresh()->status);
        $this->assertNull($r->fresh()->formulir);
    }
}
