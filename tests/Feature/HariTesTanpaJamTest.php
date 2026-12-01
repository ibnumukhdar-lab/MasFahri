<?php

namespace Tests\Feature;

use App\Filament\Resources\SpmbGelombangs\Pages\EditSpmbGelombang;
use App\Filament\Resources\SpmbGelombangs\RelationManagers\JadwalTesRelationManager;
use App\Models\Registration;
use App\Models\SpmbGelombang;
use App\Models\SpmbJadwalTes;
use App\Models\SpmbPaketSoal;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Hari tes tanpa jam: panitia cukup memilih tanggal + mencentang tahapan.
 */
class HariTesTanpaJamTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('kelola'));
        Registration::lupakanCacheJadwal();
    }

    private function admin(): User
    {
        return User::firstOrCreate(
            ['email' => 'panitia.harites@uji.test'],
            [
                'name' => 'Panitia Uji',
                'password' => 'rahasia123',
                'peran' => 'super_admin',
                'aktif' => true,
            ],
        );
    }

    private function gelombang(): SpmbGelombang
    {
        return SpmbGelombang::query()->where('tahun_ajaran', '2027/2028')->where('nama', 'Gelombang 1')->firstOrFail();
    }

    private function relationManager(SpmbGelombang $gel)
    {
        return Livewire::actingAs($this->admin())->test(JadwalTesRelationManager::class, [
            'ownerRecord' => $gel,
            'pageClass' => EditSpmbGelombang::class,
        ]);
    }

    /** @test */
    public function atur_hari_tes_membuat_tahapan_tanpa_jam(): void
    {
        $gel = $this->gelombang();

        $this->relationManager($gel)
            ->callTableAction('aturHariTes', data: [
                'tanggal' => '2026-12-14',
                'tahapan' => ['akademik', 'btq', 'wawancara'],
                'aktif' => true,
            ])
            ->assertHasNoTableActionErrors();

        $baris = SpmbJadwalTes::where('gelombang_id', $gel->id)->orderBy('urut')->get();

        $this->assertCount(3, $baris);
        $this->assertSame(['akademik', 'btq', 'wawancara'], $baris->pluck('jenis')->all());
        $this->assertTrue($baris->every(fn ($j) => $j->jam_mulai === null && $j->jam_selesai === null));
        $this->assertTrue($baris->every(fn ($j) => $j->tanggal?->toDateString() === '2026-12-14'));
        $this->assertTrue($baris->every(fn ($j) => $j->aktif));
    }

    /** @test */
    public function centang_ulang_menghapus_tahapan_yang_tidak_dicentang(): void
    {
        $gel = $this->gelombang();

        $this->relationManager($gel)->callTableAction('aturHariTes', data: [
            'tanggal' => '2026-12-14',
            'tahapan' => ['akademik', 'btq', 'wawancara'],
        ]);

        $this->relationManager($gel)->callTableAction('aturHariTes', data: [
            'tanggal' => '2026-12-14',
            'tahapan' => ['akademik'],
        ]);

        $baris = SpmbJadwalTes::where('gelombang_id', $gel->id)->get();

        $this->assertCount(1, $baris);
        $this->assertSame('akademik', $baris->first()->jenis);
    }

    /** @test */
    public function tahapan_yang_sudah_punya_paket_cbt_hanya_dinonaktifkan(): void
    {
        $gel = $this->gelombang();

        $this->relationManager($gel)->callTableAction('aturHariTes', data: [
            'tanggal' => '2026-12-14',
            'tahapan' => ['akademik', 'btq'],
        ]);

        $btq = SpmbJadwalTes::where('gelombang_id', $gel->id)->where('jenis', 'btq')->firstOrFail();
        SpmbPaketSoal::create([
            'judul' => 'Paket BTQ',
            'durasi_menit' => 30,
            'wajib' => true,
            'aktif' => true,
            'jadwal_tes_id' => $btq->id,
        ]);

        $this->relationManager($gel)->callTableAction('aturHariTes', data: [
            'tanggal' => '2026-12-14',
            'tahapan' => ['akademik'],
        ]);

        $btq->refresh();
        $this->assertFalse($btq->aktif, 'tahapan yang punya paket CBT tidak dihapus, hanya dinonaktifkan');
        $this->assertNotNull(SpmbJadwalTes::find($btq->id));
    }

    /** @test */
    public function dua_tanggal_berbeda_menjadi_dua_hari_tes(): void
    {
        $gel = $this->gelombang();

        $this->relationManager($gel)->callTableAction('aturHariTes', data: [
            'tanggal' => '2026-12-14',
            'tahapan' => ['akademik', 'btq', 'wawancara'],
        ]);

        $this->relationManager($gel)->callTableAction('aturHariTes', data: [
            'tanggal' => '2026-12-21',
            'tahapan' => ['akademik'],
        ]);

        $gel->refresh();
        $this->assertCount(2, $gel->jadwalPerHari());
        $this->assertSame(4, SpmbJadwalTes::where('gelombang_id', $gel->id)->count());
    }

    /** @test */
    public function halaman_spmb_menampilkan_tahapan_tanpa_jam(): void
    {
        $gel = $this->gelombang();

        $this->relationManager($gel)->callTableAction('aturHariTes', data: [
            'tanggal' => '2026-12-14',
            'tahapan' => ['akademik', 'btq', 'wawancara'],
        ]);

        $this->get('/spmb')
            ->assertOk()
            ->assertSee('14 Desember 2026')
            ->assertSee('Tes Potensi Akademik & Minat Bakat')
            ->assertDontSee('08.00')
            ->assertDontSee('10.30');
    }
}
