<?php

namespace Tests\Feature;

use App\Filament\Resources\Registrations\Pages\ListRegistrations;
use App\Models\Registration;
use App\Models\SpmbGelombang;
use App\Models\SpmbJadwalTes;
use App\Models\SpmbPaketSoal;
use App\Models\User;
use App\Support\PesertaTes;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Panitia menentukan HARI TES seorang peserta setelah ia masuk daftar tes.
 * Default (kolom kosong) = otomatis hari tes akademik terdekat.
 */
class PenetapanHariTesTest extends TestCase
{
    use RefreshDatabase;

    private SpmbGelombang $gel;
    private SpmbJadwalTes $hari1;
    private SpmbJadwalTes $hari2;
    private SpmbPaketSoal $paket;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('kelola'));
        Registration::lupakanCacheJadwal();
        PesertaTes::lupakanCache();
        \Illuminate\Support\Facades\Storage::fake('media');

        // Bersihkan gelombang hasil seed migrasi supaya tanggal pasti.
        SpmbJadwalTes::query()->delete();
        SpmbGelombang::query()->delete();

        $this->travelTo(Carbon::parse('2026-12-01 09:00:00'));

        $this->gel = SpmbGelombang::create([
            'tahun_ajaran' => '2027/2028', 'nama' => 'Gelombang 1', 'urut' => 1,
            'mulai' => '2026-12-01', 'selesai' => '2027-02-28', 'aktif' => true,
        ]);

        $this->hari1 = SpmbJadwalTes::create([
            'gelombang_id' => $this->gel->id, 'jenis' => 'akademik',
            'nama' => 'Tes Potensi Akademik & Minat Bakat',
            'tanggal' => '2026-12-14', 'aktif' => true, 'urut' => 1,
        ]);

        SpmbJadwalTes::create([
            'gelombang_id' => $this->gel->id, 'jenis' => 'btq',
            'nama' => "Baca Tulis Al-Qur'an", 'tanggal' => '2026-12-14', 'aktif' => true, 'urut' => 2,
        ]);

        $this->hari2 = SpmbJadwalTes::create([
            'gelombang_id' => $this->gel->id, 'jenis' => 'akademik',
            'nama' => 'Tes Potongan Akademik (hari 2)',
            'tanggal' => '2026-12-21', 'aktif' => true, 'urut' => 3,
        ]);

        $this->paket = SpmbPaketSoal::create([
            'judul' => 'TPA', 'mata_pelajaran' => 'TPA', 'durasi_menit' => 60,
            'wajib' => true, 'aktif' => true, 'jadwal_tes_id' => $this->hari1->id, 'urutan' => 1,
        ]);

        Registration::lupakanCacheJadwal();
    }

    private function panitia(): User
    {
        return User::firstOrCreate(['email' => 'panitia.hari@uji.test'], [
            'name' => 'Panitia Hari', 'password' => 'rahasia123', 'peran' => 'panitia_spmb', 'aktif' => true,
        ]);
    }

    private function peserta(string $nomor = 'SPMB-2027-8601', array $tambahan = []): Registration
    {
        return Registration::create(array_merge([
            'nomor' => $nomor,
            'tahun_ajaran' => '2027/2028',
            'nama_siswa' => 'Peserta '.$nomor,
            'nama_wali' => 'Wali Uji',
            'whatsapp' => '08120000'.substr($nomor, -4),
            'jenis_kelamin' => 'P',
            'sekolah_asal' => 'SMP Uji',
            'minat_program' => 'Reguler',
            'status' => 'tes',
            'gelombang_id' => $this->gel->id,
        ], $tambahan));
    }

    /** @test */
    public function tanpa_penetapan_peserta_otomatis_masuk_hari_tes_terdekat(): void
    {
        $r = $this->peserta();

        $this->assertNull($r->jadwal_tes_id);
        $this->assertSame('2026-12-14', $r->hariTesEfektif()?->tanggal?->toDateString());
        $this->assertStringContainsString('(otomatis)', (string) $r->hari_tes_label);

        $hari = PesertaTes::perHari($this->gel);
        $this->assertSame('2026-12-14', $hari[0]['tanggal']);
        $this->assertSame(1, $hari[0]['peserta']->count());
        $this->assertSame(0, $hari[1]['peserta']->count());
    }

    /** @test */
    public function panitia_bisa_memindahkan_peserta_ke_hari_tes_lain(): void
    {
        $r = $this->peserta();

        $this->actingAs($this->panitia());

        Livewire::test(ListRegistrations::class)
            ->callTableAction('tetapkan_hari', $r, data: ['jadwal_tes_id' => $this->hari2->id]);

        $r = $r->fresh();
        $this->assertSame($this->hari2->id, $r->jadwal_tes_id);
        $this->assertSame('2026-12-21', $r->hariTesEfektif()?->tanggal?->toDateString());
        $this->assertStringContainsString('(ditetapkan)', (string) $r->hari_tes_label);

        // Kelompok peserta ikut pindah ke hari 2.
        $hari = PesertaTes::perHari($this->gel);
        $this->assertSame(0, $hari[0]['peserta']->count());
        $this->assertSame(1, $hari[1]['peserta']->count());
    }

    /** @test */
    public function penetapan_bisa_dikosongkan_lagi_untuk_kembali_otomatis(): void
    {
        $r = $this->peserta('SPMB-2027-8602', ['jadwal_tes_id' => $this->hari2->id]);

        $this->actingAs($this->panitia());

        Livewire::test(ListRegistrations::class)
            ->callTableAction('tetapkan_hari', $r, data: ['jadwal_tes_id' => null]);

        $this->assertNull($r->fresh()->jadwal_tes_id);
        $this->assertSame('2026-12-14', $r->fresh()->hariTesEfektif()?->tanggal?->toDateString());
    }

    /** @test */
    public function penetapan_massal_berlaku_untuk_semua_terpilih(): void
    {
        $a = $this->peserta('SPMB-2027-8603');
        $b = $this->peserta('SPMB-2027-8604');

        $this->actingAs($this->panitia());

        Livewire::test(ListRegistrations::class)
            ->callTableBulkAction('tetapkan_hari', [$a->id, $b->id], data: ['jadwal_tes_id' => $this->hari2->id]);

        $this->assertSame($this->hari2->id, $a->fresh()->jadwal_tes_id);
        $this->assertSame($this->hari2->id, $b->fresh()->jadwal_tes_id);
    }

    /** @test */
    public function hari_tes_dari_gelombang_lain_ikut_memindahkan_gelombang_peserta(): void
    {
        $lain = SpmbGelombang::create([
            'tahun_ajaran' => '2027/2028', 'nama' => 'Gelombang 2', 'urut' => 2, 'aktif' => true,
        ]);
        $hariLain = SpmbJadwalTes::create([
            'gelombang_id' => $lain->id, 'jenis' => 'akademik', 'nama' => 'TPA Gelombang 2',
            'tanggal' => '2027-03-15', 'aktif' => true, 'urut' => 1,
        ]);

        $r = $this->peserta('SPMB-2027-8605');

        $this->actingAs($this->panitia());

        Livewire::test(ListRegistrations::class)
            ->callTableAction('tetapkan_hari', $r, data: ['jadwal_tes_id' => $hariLain->id]);

        $r = $r->fresh();
        $this->assertSame($hariLain->id, $r->jadwal_tes_id);
        $this->assertSame($lain->id, $r->gelombang_id);
    }

    /** @test */
    public function gerbang_cbt_mengikuti_hari_yang_ditetapkan_panitia(): void
    {
        $r = $this->peserta('SPMB-2027-8606', ['jadwal_tes_id' => $this->hari2->id]);

        // Paket tertaut hari 1, tetapi peserta ditetapkan ke hari 2.
        $this->travelTo(Carbon::parse('2026-12-21 08:00:00'));
        $this->assertTrue($this->paket->dalamJadwal($r->fresh()));
        $this->assertTrue(SpmbPaketSoal::untukPendaftar($r->fresh())->contains('id', $this->paket->id));

        $this->travelTo(Carbon::parse('2026-12-14 08:00:00'));
        $this->assertFalse($this->paket->dalamJadwal($r->fresh()));

        // Peserta tanpa penetapan: paket mengikuti jadwal paketnya sendiri (hari 1).
        $biasa = $this->peserta('SPMB-2027-8607');
        $this->assertTrue($this->paket->dalamJadwal($biasa));
    }

    /** @test */
    public function halaman_detail_menampilkan_hari_tes_yang_ditetapkan(): void
    {
        $r = $this->peserta('SPMB-2027-8608', ['jadwal_tes_id' => $this->hari2->id]);

        $this->actingAs($this->panitia())
            ->get('/kelola/pendaftaran-spmb/'.$r->id)
            ->assertOk()
            ->assertSee('Hari tes peserta')
            ->assertSee('Senin, 21 Desember 2026');
    }
}
