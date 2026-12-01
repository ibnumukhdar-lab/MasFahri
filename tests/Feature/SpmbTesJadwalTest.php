<?php

namespace Tests\Feature;

use App\Models\Registration;
use App\Models\SpmbGelombang;
use App\Models\SpmbJadwalTes;
use App\Models\SpmbPaketSoal;
use App\Models\SpmbSoal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Halaman /spmb/tes harus TERTAUT jadwal tes per gelombang:
 * paket tidak muncul (dan tidak bisa dimulai) sebelum jadwalnya tiba.
 */
class SpmbTesJadwalTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Migrasi seed sudah membuat Gelombang 1 & 2 (2027/2028) — pakai yang ada,
     * jangan create (unique tahun_ajaran+nama).
     */
    private function gelombang(string $nama = 'Gelombang 1', string $mulai = '2026-12-01', string $selesai = '2027-02-28'): SpmbGelombang
    {
        $gel = SpmbGelombang::query()->where('tahun_ajaran', '2027/2028')->where('nama', $nama)->first();

        if ($gel) {
            $gel->update(['mulai' => $mulai, 'selesai' => $selesai, 'aktif' => true]);

            return $gel->fresh();
        }

        return SpmbGelombang::create([
            'tahun_ajaran' => '2027/2028',
            'nama' => $nama,
            'urut' => 1,
            'mulai' => $mulai,
            'selesai' => $selesai,
            'aktif' => true,
        ]);
    }

    private function jadwal(SpmbGelombang $gel, string $tanggal = '2026-12-14', string $jenis = 'akademik'): SpmbJadwalTes
    {
        return SpmbJadwalTes::create([
            'gelombang_id' => $gel->id,
            'jenis' => $jenis,
            'nama' => 'Tes Potensi Akademik & Minat Bakat',
            'tanggal' => $tanggal,
            'jam_mulai' => '08:00',
            'jam_selesai' => '10:00',
            'urut' => 1,
            'aktif' => true,
        ]);
    }

    private function paket(?SpmbJadwalTes $jadwal, array $ganti = []): SpmbPaketSoal
    {
        $paket = SpmbPaketSoal::create(array_merge([
            'judul' => 'Paket TPA',
            'mata_pelajaran' => 'Tes Potensi Akademik',
            'durasi_menit' => 60,
            'urutan' => 1,
            'wajib' => true,
            'aktif' => true,
            'jadwal_tes_id' => $jadwal?->id,
        ], $ganti));

        SpmbSoal::create([
            'paket_id' => $paket->id,
            'urut' => 1,
            'teks' => 'Soal uji',
            'opsi_a' => 'A', 'opsi_b' => 'B', 'opsi_c' => 'C', 'opsi_d' => 'D', 'opsi_e' => 'E',
            'kunci' => 'A',
        ]);

        return $paket;
    }

    private function pendaftar(SpmbGelombang $gel): Registration
    {
        return Registration::create([
            'nomor' => 'SPMB-2027-9001',
            'tahun_ajaran' => '2027/2028',
            'nama_siswa' => 'Siswa Uji',
            'nama_wali' => 'Wali Uji',
            'whatsapp' => '081200000001',
            'minat_program' => 'Jalur Reguler',
            'status' => 'tes',
            'kode_tes' => 'K7X2QM',
            'gelombang_id' => $gel->id,
        ]);
    }

    /** @test */
    public function paket_tidak_muncul_sebelum_jadwal_tes(): void
    {
        $this->travelTo(Carbon::parse('2026-12-01 09:00:00'));

        $gel = $this->gelombang();
        $jadwal = $this->jadwal($gel);             // 14 Des 2026
        $this->paket($jadwal);
        $r = $this->pendaftar($gel);

        $this->assertFalse(SpmbPaketSoal::first()->dalamJadwal());

        $this->withSession(['spmb_pendaftar_id' => $r->id])
            ->get('/spmb/tes')
            ->assertOk()
            ->assertSee('Belum waktunya tes')
            ->assertSee('14 Desember 2026')
            ->assertDontSee('Paket TPA')
            ->assertDontSee('name="kode"', false);
    }

    /** @test */
    public function paket_muncul_dan_bisa_dimulai_saat_jadwal_tiba(): void
    {
        $this->travelTo(Carbon::parse('2026-12-14 08:30:00'));

        $gel = $this->gelombang();
        $jadwal = $this->jadwal($gel);
        $paket = $this->paket($jadwal);
        $r = $this->pendaftar($gel);

        $this->assertTrue($paket->fresh()->dalamJadwal());

        $this->withSession(['spmb_pendaftar_id' => $r->id])
            ->get('/spmb/tes')
            ->assertOk()
            ->assertSee('Paket TPA')
            ->assertSee('name="kode"', false)
            ->assertDontSee('Belum waktunya tes');
    }

    /** @test */
    public function paket_tanpa_jadwal_dan_tanpa_jendela_diabaikan(): void
    {
        $this->travelTo(Carbon::parse('2026-12-14 08:30:00'));

        $gel = $this->gelombang();
        $this->jadwal($gel);
        $paket = $this->paket(null, ['judul' => 'Paket Tanpa Jadwal']);
        $r = $this->pendaftar($gel);

        $this->assertFalse($paket->fresh()->dalamJadwal());

        $this->withSession(['spmb_pendaftar_id' => $r->id])
            ->get('/spmb/tes')
            ->assertOk()
            ->assertDontSee('Paket Tanpa Jadwal');
    }

    /** @test */
    public function paket_gelombang_lain_tidak_muncul(): void
    {
        $this->travelTo(Carbon::parse('2026-12-14 08:30:00'));

        $gel1 = $this->gelombang();
        $gel2 = $this->gelombang('Gelombang 2', '2027-03-01', '2027-06-30');
        $this->jadwal($gel1);
        $jadwal2 = $this->jadwal($gel2, '2027-03-15');
        $this->paket($jadwal2, ['judul' => 'Paket Gelombang 2']);

        $r = $this->pendaftar($gel1);

        $this->withSession(['spmb_pendaftar_id' => $r->id])
            ->get('/spmb/tes')
            ->assertOk()
            ->assertDontSee('Paket Gelombang 2');
    }

    /** @test */
    public function mulai_tes_menolak_paket_bukan_jadwal_gelombangnya(): void
    {
        $this->travelTo(Carbon::parse('2027-03-15 08:30:00'));

        $gel1 = $this->gelombang();
        $gel2 = $this->gelombang('Gelombang 2', '2027-03-01', '2027-06-30');
        $jadwal1 = $this->jadwal($gel1, '2026-12-14');
        $jadwal2 = $this->jadwal($gel2, '2027-03-15');
        $this->paket($jadwal1, ['judul' => 'Paket G1']);
        $paket2 = $this->paket($jadwal2, ['judul' => 'Paket G2', 'urutan' => 2]);

        $r = $this->pendaftar($gel1);

        $this->withSession(['spmb_pendaftar_id' => $r->id])
            ->post('/spmb/tes/mulai', ['kode' => 'K7X2QM', 'paket_id' => $paket2->id])
            ->assertSessionHasErrors(['kode']);

        $this->assertSame(0, $r->ujianSemua()->count());
    }

    /** @test */
    public function pendaftar_tanpa_gelombang_memakai_gelombang_berjalan(): void
    {
        $this->travelTo(Carbon::parse('2026-12-01 09:00:00'));

        $gel = $this->gelombang();          // 1 Des 2026 – 28 Feb 2027 = sedang berjalan
        $this->jadwal($gel, '2026-12-14');

        // Paket manual (tanpa tautan jadwal) yang jendelanya kebetulan terbuka.
        $this->paket(null, [
            'judul' => 'Paket Manual Lama',
            'mulai_pada' => '2026-11-26 12:00:00',
            'selesai_pada' => '2027-01-26 12:00:00',
            'tanggal_tes' => '2026-11-27',
        ]);

        $r = $this->pendaftar($gel);
        $r->update(['gelombang_id' => null]);   // data lama: belum punya gelombang

        $this->withSession(['spmb_pendaftar_id' => $r->id])
            ->get('/spmb/tes')
            ->assertOk()
            ->assertSee('Belum ada paket tes untuk gelombang Anda')
            ->assertDontSee('Paket Manual Lama');
    }

    /** @test */
    public function mulai_tes_diterima_saat_jadwal_terbuka(): void
    {
        $this->travelTo(Carbon::parse('2026-12-14 08:30:00'));

        $gel = $this->gelombang();
        $jadwal = $this->jadwal($gel);
        $paket = $this->paket($jadwal);
        $r = $this->pendaftar($gel);

        $this->withSession(['spmb_pendaftar_id' => $r->id])
            ->post('/spmb/tes/mulai', ['kode' => 'K7X2QM', 'paket_id' => $paket->id])
            ->assertSessionHasNoErrors();

        $this->assertSame(1, $r->ujianSemua()->count());
    }
}
