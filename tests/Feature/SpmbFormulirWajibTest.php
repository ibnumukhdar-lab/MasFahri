<?php

namespace Tests\Feature;

use App\Models\Registration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Formulir SPMB publik: SEMUA isian wajib, kecuali bukti transfer.
 */
class SpmbFormulirWajibTest extends TestCase
{
    use RefreshDatabase;

    private function dataLengkap(array $ganti = []): array
    {
        return array_merge([
            'nama_wali' => 'Wali Uji',
            'nama_siswa' => 'Siswa Uji',
            'jenis_kelamin' => 'Perempuan',
            'sekolah_asal' => 'SMP Negeri 1 Sampit',
            'minat_program' => 'Jalur Reguler',
            'tahun_ajaran' => '2027/2028',
            'whatsapp' => '081234567890',
            'catatan' => 'Catatan uji',
        ], $ganti);
    }

    /** @test */
    public function formulir_kosong_ditolak_dan_semua_isian_wajib_ditandai(): void
    {
        $res = $this->post('/spmb', ['tahun_ajaran' => '2027/2028']);

        $res->assertSessionHasErrors([
            'nama_wali', 'nama_siswa', 'jenis_kelamin', 'sekolah_asal', 'minat_program', 'whatsapp',
        ]);

        // Bukti transfer tidak ikut diminta.
        $res->assertSessionDoesntHaveErrors(['bukti_transfer']);

        $this->assertSame(0, Registration::count());
    }

    /** @test */
    public function formulir_lengkap_tanpa_bukti_transfer_diterima(): void
    {
        $res = $this->post('/spmb', $this->dataLengkap());

        $res->assertSessionHasNoErrors();
        $res->assertRedirectContains('/spmb/status');

        $this->assertSame(1, Registration::count());

        $r = Registration::first();
        $this->assertSame('Siswa Uji', $r->nama_siswa);
        $this->assertSame('SMP Negeri 1 Sampit', $r->sekolah_asal);
        $this->assertSame('Jalur Reguler', $r->minat_program);
        $this->assertSame('081234567890', $r->whatsapp);
        $this->assertNull($r->bukti_transfer);
        $this->assertSame('baru', $r->status);
    }

    /** @test */
    public function jenis_kelamin_di_luar_pilihan_ditolak(): void
    {
        $this->post('/spmb', $this->dataLengkap(['jenis_kelamin' => 'Lainnya']))
            ->assertSessionHasErrors(['jenis_kelamin']);

        $this->assertSame(0, Registration::count());
    }

    /** @test */
    public function nomor_whatsapp_terlalu_pendek_ditolak(): void
    {
        $this->post('/spmb', $this->dataLengkap(['whatsapp' => '12345']))
            ->assertSessionHasErrors(['whatsapp']);

        $this->assertSame(0, Registration::count());
    }

    /** @test */
    public function catatan_boleh_kosong(): void
    {
        $data = $this->dataLengkap();
        unset($data['catatan']);

        $this->post('/spmb', $data)->assertSessionHasNoErrors();

        $this->assertSame(1, Registration::count());
    }

    /** @test */
    public function halaman_formulir_menampilkan_penanda_wajib(): void
    {
        $this->get('/spmb')
            ->assertOk()
            ->assertSee('Semua isian wajib diisi', false)
            ->assertSee('satu-satunya isian opsional', false)
            ->assertSee('name="jenis_kelamin" required', false)
            ->assertSee('name="whatsapp"', false);
    }
}
