<?php

namespace Tests\Feature;

use App\Filament\Resources\Registrations\Pages\ListRegistrations;
use App\Models\Registration;
use App\Models\SpmbGelombang;
use App\Models\SpmbJadwalTes;
use App\Models\SpmbPaketSoal;
use App\Models\SpmbSoal;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Penetapan gelombang oleh panitia + tes terpaku HARI + keputusan tes terlewat.
 */
class SpmbGelombangKeputusanTest extends TestCase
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
        return User::create([
            'name' => 'Panitia Uji',
            'email' => 'panitia.gelombang@uji.test',
            'password' => 'rahasia123',
            'peran' => 'super_admin',
            'aktif' => true,
        ]);
    }

    private function gelombang(string $nama = 'Gelombang 1'): SpmbGelombang
    {
        return SpmbGelombang::query()->where('tahun_ajaran', '2027/2028')->where('nama', $nama)->firstOrFail();
    }

    private function jadwal(SpmbGelombang $gel, string $tanggal, string $jenis = 'akademik'): SpmbJadwalTes
    {
        return SpmbJadwalTes::create([
            'gelombang_id' => $gel->id,
            'jenis' => $jenis,
            'nama' => 'Tes Potensi Akademik',
            'tanggal' => $tanggal,
            'jam_mulai' => '08:00',
            'jam_selesai' => '10:00',
            'urut' => 1,
            'aktif' => true,
        ]);
    }

    private function paket(SpmbJadwalTes $jadwal, string $judul = 'Paket TPA'): SpmbPaketSoal
    {
        $paket = SpmbPaketSoal::create([
            'judul' => $judul,
            'durasi_menit' => 60,
            'urutan' => 1,
            'wajib' => true,
            'aktif' => true,
            'jadwal_tes_id' => $jadwal->id,
        ]);

        SpmbSoal::create([
            'paket_id' => $paket->id,
            'urut' => 1,
            'teks' => 'Soal uji',
            'opsi_a' => 'A', 'opsi_b' => 'B', 'opsi_c' => 'C', 'opsi_d' => 'D', 'opsi_e' => 'E',
            'kunci' => 'A',
        ]);

        return $paket;
    }

    private function pendaftar(SpmbGelombang $gel, array $ganti = []): Registration
    {
        return Registration::create(array_merge([
            'nomor' => 'SPMB-2027-9001',
            'tahun_ajaran' => '2027/2028',
            'nama_siswa' => 'Siswa Uji',
            'nama_wali' => 'Wali Uji',
            'whatsapp' => '081200000001',
            'minat_program' => 'Jalur Reguler',
            'status' => 'tes',
            'kode_tes' => 'K7X2QM',
            'gelombang_id' => $gel->id,
        ], $ganti));
    }

    /** @test */
    public function akses_tes_terpaku_pada_hari_bukan_jam(): void
    {
        $gel = $this->gelombang();
        $jadwal = $this->jadwal($gel, '2026-12-14');
        $this->paket($jadwal);
        $r = $this->pendaftar($gel);

        // Pukul 05.30 — jadwal resmi 08.00, tapi hari tes sudah boleh diakses.
        $this->travelTo(Carbon::parse('2026-12-14 05:30:00'));
        $this->withSession(['spmb_pendaftar_id' => $r->id])
            ->get('/spmb/tes')
            ->assertOk()
            ->assertSee('Hari tes hari ini')
            ->assertSee('Paket TPA')
            ->assertSee('name="kode"', false);

        // Pukul 22.00 masih hari yang sama — tetap terbuka.
        $this->travelTo(Carbon::parse('2026-12-14 22:00:00'));
        $this->withSession(['spmb_pendaftar_id' => $r->id])
            ->get('/spmb/tes')
            ->assertOk()
            ->assertSee('Paket TPA');

        // Keesokan hari — tertutup lagi.
        $this->travelTo(Carbon::parse('2026-12-15 00:10:00'));
        $this->withSession(['spmb_pendaftar_id' => $r->id])
            ->get('/spmb/tes')
            ->assertOk()
            ->assertDontSee('Paket TPA')
            ->assertDontSee('name="kode"', false);
    }

    /** @test */
    public function panitia_bisa_menetapkan_gelombang_lewat_aksi_baris(): void
    {
        $gel2 = $this->gelombang('Gelombang 2');
        $r = $this->pendaftar($this->gelombang());

        Livewire::actingAs($this->admin())
            ->test(ListRegistrations::class)
            ->callTableAction('tetapkan_gelombang', $r, data: ['gelombang_id' => $gel2->id])
            ->assertHasNoTableActionErrors();

        $this->assertSame($gel2->id, $r->fresh()->gelombang_id);
    }

    /** @test */
    public function panitia_bisa_menetapkan_gelombang_massal(): void
    {
        $gel2 = $this->gelombang('Gelombang 2');
        $gel1 = $this->gelombang();
        $a = $this->pendaftar($gel1);
        $b = $this->pendaftar($gel1, ['nomor' => 'SPMB-2027-9002', 'nama_siswa' => 'Siswa Dua', 'kode_tes' => 'K7X2QN']);

        Livewire::actingAs($this->admin())
            ->test(ListRegistrations::class)
            ->callTableBulkAction('tetapkan_gelombang', [$a->id, $b->id], data: ['gelombang_id' => $gel2->id])
            ->assertHasNoTableBulkActionErrors();

        $this->assertSame($gel2->id, $a->fresh()->gelombang_id);
        $this->assertSame($gel2->id, $b->fresh()->gelombang_id);
    }

    /** @test */
    public function keputusan_ikut_tes_berikutnya_membuka_paket_pada_hari_susulan(): void
    {
        $gel = $this->gelombang();
        $jadwal1 = $this->jadwal($gel, '2026-12-14');
        $jadwal2 = $this->jadwal($gel, '2026-12-21');
        $this->paket($jadwal1);
        $r = $this->pendaftar($gel);

        // H+1 hari tes pertama: terlewat, belum diputuskan.
        $this->travelTo(Carbon::parse('2026-12-15 09:00:00'));
        $this->assertNotNull($r->fresh()->terlewatHariTes());
        $this->assertTrue($r->fresh()->menungguKeputusanTes());

        $this->withSession(['spmb_pendaftar_id' => $r->id])
            ->get('/spmb/tes')
            ->assertOk()
            ->assertSee('terlewat hari tes')
            ->assertSee('Jadwal tes berikutnya');

        Livewire::actingAs($this->admin())
            ->test(ListRegistrations::class)
            ->callTableAction('keputusan_terlewat', $r, data: [
                'keputusan_terlewat' => 'ikut_berikutnya',
                'tes_ikut_jadwal_id' => $jadwal2->id,
            ])
            ->assertHasNoTableActionErrors();

        $segar = $r->fresh();
        $this->assertSame('ikut_berikutnya', $segar->keputusan_terlewat);
        $this->assertSame($jadwal2->id, $segar->tes_ikut_jadwal_id);
        $this->assertFalse($segar->menungguKeputusanTes());

        // Hari susulan (sebelum jam tes) — paket terbuka & bisa dimulai.
        $this->travelTo(Carbon::parse('2026-12-21 06:00:00'));
        $this->withSession(['spmb_pendaftar_id' => $r->id])
            ->get('/spmb/tes')
            ->assertOk()
            ->assertSee('Hari tes susulan Anda')
            ->assertSee('Paket TPA');

        $this->withSession(['spmb_pendaftar_id' => $r->id])
            ->post('/spmb/tes/mulai', ['kode' => 'K7X2QM', 'paket_id' => SpmbPaketSoal::first()->id])
            ->assertSessionHasNoErrors();

        $this->assertSame(1, $r->ujianSemua()->count());
    }

    /** @test */
    public function keputusan_tidak_diikutkan_tampil_di_halaman_pendaftar(): void
    {
        $gel = $this->gelombang();
        $this->paket($this->jadwal($gel, '2026-12-14'));
        $r = $this->pendaftar($gel);

        $this->travelTo(Carbon::parse('2026-12-15 09:00:00'));

        Livewire::actingAs($this->admin())
            ->test(ListRegistrations::class)
            ->callTableAction('keputusan_terlewat', $r, data: [
                'keputusan_terlewat' => 'tidak_diikutkan',
            ])
            ->assertHasNoTableActionErrors();

        $this->assertSame('tidak_diikutkan', $r->fresh()->keputusan_terlewat);
        $this->assertNull($r->fresh()->tes_ikut_jadwal_id);

        $this->withSession(['spmb_pendaftar_id' => $r->id])
            ->get('/spmb/tes')
            ->assertOk()
            ->assertSee('tidak diikutkan pada tahap tes')
            ->assertDontSee('Paket TPA');
    }

    /** @test */
    public function jadwal_susulan_dari_gelombang_lain_ikut_memindahkan_gelombang(): void
    {
        $gel1 = $this->gelombang();
        $gel2 = $this->gelombang('Gelombang 2');
        $this->paket($this->jadwal($gel1, '2026-12-14'));
        $jadwal2 = $this->jadwal($gel2, '2027-03-15');

        $r = $this->pendaftar($gel1);
        $this->travelTo(Carbon::parse('2026-12-15 09:00:00'));

        Livewire::actingAs($this->admin())
            ->test(ListRegistrations::class)
            ->callTableAction('keputusan_terlewat', $r, data: [
                'keputusan_terlewat' => 'ikut_berikutnya',
                'tes_ikut_jadwal_id' => $jadwal2->id,
            ])
            ->assertHasNoTableActionErrors();

        $segar = $r->fresh();
        $this->assertSame($gel2->id, $segar->gelombang_id, 'gelombang harus ikut pindah ke gelombang jadwal susulan');
        $this->assertSame($jadwal2->id, $segar->tes_ikut_jadwal_id);
    }
}
