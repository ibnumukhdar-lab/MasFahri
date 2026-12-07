<?php

namespace Tests\Feature;

use App\Filament\Resources\Registrations\Pages\ListRegistrations;
use App\Models\Registration;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Setiap tab tahapan di /kelola/pendaftaran-spmb wajib menampilkan jumlah pendaftar
 * pada tahap itu (termasuk tab "Tes"), bukan hanya tab "Semua" dan "Belum terverifikasi".
 */
class TabPendaftaranTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('kelola'));
        Registration::lupakanCacheJadwal();
    }

    private function panitia(): User
    {
        return User::create([
            'name' => 'Panitia Tab',
            'email' => 'panitia.tab@uji.test',
            'password' => 'rahasia123',
            'peran' => 'super_admin',
            'aktif' => true,
        ]);
    }

    private function daftar(string $status, int $jumlah): void
    {
        for ($i = 1; $i <= $jumlah; $i++) {
            Registration::create([
                'nomor' => 'SPMB-2027-'.substr(md5($status.$i.microtime(true)), 0, 4).$i,
                'tahun_ajaran' => '2027/2028',
                'nama_siswa' => 'Siswa '.$status.' '.$i,
                'nama_wali' => 'Wali '.$status,
                'whatsapp' => '0812000000'.$i,
                'jenis_kelamin' => 'L',
                'sekolah_asal' => 'SMP Uji',
                'minat_program' => 'Reguler',
                'status' => $status,
            ]);
        }
    }

    /**
     * Peta label tab => angka badge dari HTML tabel pendaftaran.
     *
     * @return array<string, string>
     */
    private function badgeTab(string $html): array
    {
        $hasil = [];

        preg_match_all('#<button[^>]*role="tab".*?</button>#s', $html, $tombol);

        foreach ($tombol[0] as $blok) {
            if (! preg_match('#fi-tabs-item-label">\s*(.*?)\s*</span>#s', $blok, $label)) {
                continue;
            }

            $hasil[trim($label[1])] = preg_match('#fi-badge-label">\s*(\d+)#s', $blok, $angka)
                ? $angka[1]
                : null;
        }

        return $hasil;
    }

    /** @test */
    public function semua_tab_tahapan_menampilkan_jumlah(): void
    {
        $this->actingAs($this->panitia());

        $this->daftar('baru', 2);
        $this->daftar('dihubungi', 1);
        $this->daftar('lengkapi_formulir', 3);
        $this->daftar('tes', 4);
        $this->daftar('diterima', 1);
        $this->daftar('ditolak', 2);

        $badge = $this->badgeTab(Livewire::test(ListRegistrations::class)->html());

        $this->assertSame([
            'Semua' => '13',
            'Belum terverifikasi' => '2',
            'Dihubungi' => '1',
            'Lengkapi formulir' => '3',
            'Tes' => '4',
            'Diterima' => '1',
            'Ditolak' => '2',
        ], $badge);
    }

    /** @test */
    public function tab_tes_tetap_menampilkan_nol_bila_kosong(): void
    {
        $this->actingAs($this->panitia());
        $this->daftar('baru', 1);

        $badge = $this->badgeTab(Livewire::test(ListRegistrations::class)->html());

        $this->assertSame('1', $badge['Belum terverifikasi']);
        $this->assertSame('0', $badge['Tes']);
        $this->assertSame('0', $badge['Diterima']);
        $this->assertSame('0', $badge['Ditolak']);
    }
}
