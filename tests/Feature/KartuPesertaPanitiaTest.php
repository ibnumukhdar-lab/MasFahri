<?php

namespace Tests\Feature;

use App\Models\Registration;
use App\Models\SpmbGelombang;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Cetak kartu peserta versi panitia (/kartu-peserta).
 *
 * Kasus nyata: pendaftar gaptek tidak bisa mencetak sendiri, atau lupa
 * membawa kartunya saat hari tes — panitia mencetak dari panel /kelola.
 */
class KartuPesertaPanitiaTest extends TestCase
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
            ['email' => 'panitia.kartu@uji.test'],
            [
                'name' => 'Panitia SPMB',
                'password' => 'rahasia123',
                'peran' => $peran,
                'aktif' => true,
            ],
        );
    }

    private function gelombang(): SpmbGelombang
    {
        return SpmbGelombang::query()
            ->where('tahun_ajaran', '2027/2028')
            ->where('nama', 'Gelombang 1')
            ->firstOrFail();
    }

    private function pendaftar(string $nomor, string $nama): Registration
    {
        return Registration::create([
            'nomor' => $nomor,
            'tahun_ajaran' => '2027/2028',
            'nama_siswa' => $nama,
            'nama_wali' => 'Wali '.$nama,
            'whatsapp' => '081234567890',
            'jenis_kelamin' => 'L',
            'sekolah_asal' => 'SMP Negeri 1 Sampit',
            'minat_program' => 'Reguler',
            'status' => 'tes',
            'gelombang_id' => $this->gelombang()->id,
        ]);
    }

    /** @test */
    public function tamu_diarahkan_ke_halaman_masuk(): void
    {
        $r = $this->pendaftar('SPMB-2027-8101', 'Ahmad Uji');

        $this->get('/kartu-peserta/'.$r->id)->assertRedirect('/login');
    }

    /** @test */
    public function pengguna_tanpa_akses_panel_ditolak(): void
    {
        $r = $this->pendaftar('SPMB-2027-8102', 'Budi Uji');
        $guru = User::create([
            'name' => 'Guru Biasa',
            'email' => 'guru.kartu@uji.test',
            'password' => 'rahasia123',
            'peran' => 'guru',
            'aktif' => true,
        ]);

        $this->actingAs($guru)->get('/kartu-peserta/'.$r->id)->assertForbidden();
    }

    /** @test */
    public function panitia_melihat_kartu_lengkap_dengan_kode_tes_terbit(): void
    {
        $r = $this->pendaftar('SPMB-2027-8103', 'Citra Uji');

        $this->assertNull($r->kode_tes);

        $this->actingAs($this->panitia())
            ->get('/kartu-peserta/'.$r->id)
            ->assertOk()
            ->assertSee('Kartu Peserta Tes Penerimaan Murid Baru')
            ->assertSee('SPMB-2027-8103')
            ->assertSee('Citra Uji')
            ->assertSee('Gelombang 1')
            ->assertSeeInOrder(['Jalur', 'Hari tes', 'Senin, 14 Desember 2026'])
            ->assertSee('Cetak')
            ->assertSee('Tahap tes')
            // Rincian tahapan tidak diulang di blok hari tes.
            ->assertDontSee('Tes Potensi Akademik & Minat Bakat');

        $r->refresh();
        $this->assertNotNull($r->kode_tes, 'membuka kartu menerbitkan kode tes bila belum ada');
        $this->assertSame(6, strlen($r->kode_tes));

        $this->actingAs($this->panitia())
            ->get('/kartu-peserta/'.$r->id)
            ->assertSee($r->kode_tes);
    }

    /** @test */
    public function kode_tes_yang_sudah_ada_tidak_diganti(): void
    {
        $r = $this->pendaftar('SPMB-2027-8104', 'Dedi Uji');
        $r->update(['kode_tes' => 'AB2CD3']);

        $this->actingAs($this->panitia())->get('/kartu-peserta/'.$r->id)->assertSee('AB2CD3');

        $this->assertSame('AB2CD3', $r->refresh()->kode_tes);
    }

    /** @test */
    public function cetak_banyak_kartu_sekaligus(): void
    {
        $a = $this->pendaftar('SPMB-2027-8105', 'Eka Uji');
        $b = $this->pendaftar('SPMB-2027-8106', 'Fajar Uji');

        $html = $this->actingAs($this->panitia())
            ->get('/kartu-peserta?ids='.$a->id.','.$b->id)
            ->assertOk()
            ->assertSee('Eka Uji')
            ->assertSee('Fajar Uji')
            ->assertSee('2 peserta · 4 kartu')
            ->getContent();

        $this->assertSame(2, substr_count($html, 'class="peserta"'), 'satu blok per peserta');
        $this->assertSame(4, substr_count($html, 'class="kartu'), 'tiap peserta punya kartu siswa + kartu wali');
        $this->assertNotNull($a->refresh()->kode_tes);
        $this->assertNotNull($b->refresh()->kode_tes);
    }

    /** @test */
    public function tanpa_id_atau_id_asing_menghasilkan_404(): void
    {
        $this->actingAs($this->panitia())->get('/kartu-peserta')->assertNotFound();
        $this->actingAs($this->panitia())->get('/kartu-peserta?ids=999999')->assertNotFound();
    }

    /** @test */
    public function tombol_cetak_tersedia_di_tabel_dan_halaman_detail(): void
    {
        $r = $this->pendaftar('SPMB-2027-8107', 'Gita Uji');
        $panitia = $this->panitia();

        $this->actingAs($panitia)
            ->get('/kelola/pendaftaran-spmb')
            ->assertOk()
            ->assertSee(route('kartu-peserta.cetak', $r), false);

        $this->actingAs($panitia)
            ->get('/kelola/pendaftaran-spmb/'.$r->id)
            ->assertOk()
            ->assertSee('Cetak kartu peserta');
    }

    /** @test */
    public function cetak_massal_membuka_tautan_halaman_cetak(): void
    {
        $a = $this->pendaftar('SPMB-2027-8108', 'Hana Uji');
        $b = $this->pendaftar('SPMB-2027-8109', 'Irfan Uji');

        \Livewire\Livewire::actingAs($this->panitia())
            ->test(\App\Filament\Resources\Registrations\Pages\ListRegistrations::class)
            ->assertTableBulkActionExists('kartu_peserta')
            ->mountTableBulkAction('kartu_peserta', [$a->id, $b->id]);

        // Isi popup (modal) dirender Filament di komponen terpisah, jadi periksa view-nya langsung.
        $tautan = route('kartu-peserta.banyak', ['ids' => $a->id.','.$b->id]);

        $this->view('filament.kartu-peserta-bulk', ['jumlah' => 2, 'tautan' => $tautan])
            ->assertSee('2 kartu peserta')
            ->assertSee('Buka halaman cetak')
            ->assertSee($tautan, false);
    }

    /** @test */
    public function kartu_menampilkan_pas_foto_dan_kotak_paraf_tiap_tahap(): void
    {
        $r = $this->pendaftar('SPMB-2027-8110', 'Joko Uji');

        \App\Models\SpmbFormulir::create([
            'registration_id' => $r->id,
            'foto_latar_merah' => 'spmb-formulir/uji-foto.jpg',
        ]);

        $html = $this->actingAs($this->panitia())
            ->get('/kartu-peserta/'.$r->id)
            ->assertOk()
            ->assertSee('Pas foto Joko Uji')
            ->assertSee('spmb-formulir/uji-foto.jpg', false)
            ->assertSee('Paraf panitia')
            ->assertDontSee('<div class="foto-kosong">', false)
            ->getContent();

        $this->assertSame(3, substr_count($html, 'class="paraf"'), 'satu kotak paraf untuk tiap tahap tes');
        $this->assertSame(1, substr_count($html, 'class="paraf paraf-wali"'), 'kartu wali punya kotak paraf sendiri');
    }

    /** @test */
    public function kartu_siswa_memuat_login_area_pendaftar(): void
    {
        $r = $this->pendaftar('SPMB-2027-8113', 'Mila Uji');

        $this->actingAs($this->panitia())
            ->get('/kartu-peserta/'.$r->id)
            ->assertOk()
            ->assertSee('Login halaman SPMB')
            ->assertSee('smaitarafah.sch.id/spmb/masuk')
            ->assertSee('Kode akun')
            ->assertSee('Kata sandi')
            ->assertSee('081234567890')
            ->assertSee('bukan untuk masuk halaman profil');
    }

    /** @test */
    public function kartu_terpisah_untuk_siswa_dan_wali_dengan_garis_gunting(): void
    {
        $r = $this->pendaftar('SPMB-2027-8112', 'Lukman Uji');
        $r->update(['kota_asal' => 'Sampit']);

        \App\Models\SpmbFormulir::create([
            'registration_id' => $r->id,
            'ayah_nama' => 'Bapak Uji',
            'ibu_nama' => 'Ibu Uji',
        ]);

        $html = $this->actingAs($this->panitia())
            ->get('/kartu-peserta/'.$r->id)
            ->assertOk()
            ->assertSee('Dibawa siswa')
            ->assertSee('Dibawa wali')
            ->assertSee('Potong di sini')
            // kartu wali memuat: nama ortu, nama wali, nama anak, kota asal
            ->assertSee('Bapak Uji')
            ->assertSee('Ibu Uji')
            ->assertSee('Nama wali')
            ->assertSee('Nama anak')
            ->assertSee('Lukman Uji')
            ->assertSee('Kota asal')
            ->assertSee('Sampit')
            ->assertSee('paraf-wali', false)
            ->getContent();

        $this->assertSame(1, substr_count($html, 'class="peserta"'));
        $this->assertSame(2, substr_count($html, 'class="kartu'));
        $this->assertSame(4, substr_count($html, 'class="paraf'), '3 paraf tahap tes + 1 paraf wali');
    }

    /** @test */
    public function foto_yang_belum_diunggah_memakai_bingkai_kosong(): void
    {
        $r = $this->pendaftar('SPMB-2027-8111', 'Kiki Uji');

        $html = $this->actingAs($this->panitia())
            ->get('/kartu-peserta/'.$r->id)
            ->assertOk()
            ->assertSee('foto-kosong', false)
            ->getContent();

        $this->assertSame(3, substr_count($html, 'class="paraf"'));
        $this->assertSame(1, substr_count($html, 'class="paraf paraf-wali"'));
    }
}
