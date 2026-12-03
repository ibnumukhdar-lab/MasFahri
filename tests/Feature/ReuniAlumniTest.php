<?php

namespace Tests\Feature;

use App\Filament\Resources\ReuniKonfirmasis\Pages\ListReuniKonfirmasis;
use App\Models\ReuniKonfirmasi;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Konfirmasi kehadiran Reuni Alumni & Mau'izhah Hasanah (Palangka Raya).
 */
class ReuniAlumniTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('kelola'));
    }

    private function panitia(string $peran = 'panitia_spmb'): User
    {
        return User::firstOrCreate(
            ['email' => 'panitia.reuni@uji.test'],
            ['name' => 'Panitia Reuni', 'password' => 'rahasia123', 'peran' => $peran, 'aktif' => true],
        );
    }

    /** @test */
    public function halaman_undangan_tampil_dengan_rincian_acara(): void
    {
        $this->get('/reuni-alumni')
            ->assertOk()
            ->assertSee('Reuni Alumni SMA IT Arafah')
            ->assertSee('Rabu, 9 Desember 2026')
            ->assertSee('Syekh Dr. Ahmad Hasan')
            ->assertSee('Ustadz M. Daniel Syatta')
            ->assertSee('Mau&#039;izhah Hasanah', false)
            ->assertSee('Palangka Raya')
            ->assertSee('Konfirmasi kehadiran');
    }

    /** @test */
    public function alumni_bisa_konfirmasi_dan_mendapat_kartu(): void
    {
        $this->post('/reuni-alumni', [
            'nama' => 'Ahmad Alumni',
            'whatsapp' => '0812-3456-7890',
            'angkatan' => '2021',
            'jumlah_orang' => 3,
        ])->assertRedirect();

        $row = ReuniKonfirmasi::firstOrFail();

        $this->assertSame('Ahmad Alumni', $row->nama);
        $this->assertSame('6281234567890', $row->whatsapp, 'nomor dinormalkan ke 62…');
        $this->assertSame('2021', $row->angkatan);
        $this->assertSame(3, (int) $row->jumlah_orang);
        $this->assertSame('REUNI-2026-0001', $row->kode);

        $this->get('/reuni-alumni/'.$row->kode)
            ->assertOk()
            ->assertSee('Ahmad Alumni')
            ->assertSee('REUNI-2026-0001')
            ->assertSee('3 orang');
    }

    /** @test */
    public function nama_dan_nomor_wa_wajib_valid(): void
    {
        $this->post('/reuni-alumni', ['nama' => '', 'whatsapp' => ''])
            ->assertSessionHasErrors(['nama', 'whatsapp']);

        $this->post('/reuni-alumni', ['nama' => 'Budi', 'whatsapp' => '0812'])
            ->assertSessionHasErrors('whatsapp');

        $this->assertSame(0, ReuniKonfirmasi::count());
    }

    /** @test */
    public function konfirmasi_ulang_nomor_sama_memperbarui_satu_baris(): void
    {
        $this->post('/reuni-alumni', ['nama' => 'Citra', 'whatsapp' => '081200000001', 'jumlah_orang' => 1]);
        $this->post('/reuni-alumni', ['nama' => 'Citra Lestari', 'whatsapp' => '+62 812-0000-0001', 'jumlah_orang' => 2]);

        $this->assertSame(1, ReuniKonfirmasi::count());

        $row = ReuniKonfirmasi::firstOrFail();
        $this->assertSame('Citra Lestari', $row->nama);
        $this->assertSame(2, (int) $row->jumlah_orang);
    }

    /** @test */
    public function honeypot_menolak_kiriman_bot(): void
    {
        $this->post('/reuni-alumni', [
            'nama' => 'Bot Spam',
            'whatsapp' => '081200000009',
            'website' => 'http://spam.example',
        ])->assertRedirect(route('reuni.index'));

        $this->assertSame(0, ReuniKonfirmasi::count());
    }

    /** @test */
    public function undangan_bisa_disimpan_ke_kalender(): void
    {
        $this->post('/reuni-alumni', ['nama' => 'Dewi', 'whatsapp' => '081200000002']);
        $row = ReuniKonfirmasi::firstOrFail();

        $respon = $this->get('/reuni-alumni/'.$row->kode.'/kalender.ics');

        $respon->assertOk();
        $this->assertStringContainsString('text/calendar', $respon->headers->get('content-type'));
        $this->assertStringContainsString('BEGIN:VEVENT', $respon->getContent());
        $this->assertStringContainsString('DTSTART;TZID=Asia/Makassar:20261209T193000', $respon->getContent());
    }

    /** @test */
    public function panitia_melihat_daftar_dan_bisa_menandai_check_in(): void
    {
        $this->post('/reuni-alumni', ['nama' => 'Eka', 'whatsapp' => '081200000003']);

        $this->actingAs($this->panitia())->get('/kelola/reuni-alumni')->assertOk()->assertSee('Eka');

        Livewire::actingAs($this->panitia())
            ->test(ListReuniKonfirmasis::class)
            ->callTableAction('check_in', ReuniKonfirmasi::firstOrFail())
            ->assertHasNoTableActionErrors();

        $this->assertNotNull(ReuniKonfirmasi::firstOrFail()->hadir_pada);
    }

    /** @test */
    public function csv_hanya_untuk_pengguna_panel(): void
    {
        $this->post('/reuni-alumni', ['nama' => 'Fajar', 'whatsapp' => '081200000004']);

        $this->get('/kelola/reuni-alumni/unduh.csv')->assertRedirect('/login');

        $respon = $this->actingAs($this->panitia())->get('/kelola/reuni-alumni/unduh.csv');
        $respon->assertOk();
        $this->assertStringContainsString('Fajar', $respon->streamedContent());
    }
}
