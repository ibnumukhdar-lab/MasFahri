<?php

namespace Tests\Feature;

use App\Filament\Resources\SpmbGelombangs\SpmbGelombangResource;
use App\Models\Registration;
use App\Models\SpmbGelombang;
use App\Models\SpmbJadwalTes;
use App\Models\SpmbPaketSoal;
use App\Models\SpmbUjian;
use App\Models\User;
use App\Support\PesertaTes;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Peserta tes TERDATA OTOMATIS dari status pendaftar (tahap tes), lalu ditempatkan
 * pada hari tes gelombangnya. Halaman /kelola/gelombang-spmb/{id}/peserta dan kolom
 * "Peserta tes" di daftar gelombang membaca perhitungan yang sama (App\Support\PesertaTes).
 */
class PesertaGelombangTest extends TestCase
{
    use RefreshDatabase;

    private SpmbGelombang $gel;
    private SpmbJadwalTes $jadwal;
    private SpmbPaketSoal $paket;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('kelola'));
        Registration::lupakanCacheJadwal();
        \Illuminate\Support\Facades\Storage::fake('media');
        \App\Support\PesertaTes::lupakanCache();

        // Migrasi 2026_11_28_100000 men-seed 2 gelombang 2027/2028; bersihkan dulu
        // supaya tanggal & tahapan pada uji ini pasti.
        SpmbJadwalTes::query()->delete();
        SpmbGelombang::query()->delete();

        $this->gel = SpmbGelombang::create([
            'tahun_ajaran' => '2027/2028',
            'nama' => 'Gelombang 1',
            'urut' => 1,
            'mulai' => now()->subDay()->toDateString(),
            'selesai' => now()->addMonths(2)->toDateString(),
            'aktif' => true,
        ]);

        $this->jadwal = SpmbJadwalTes::create([
            'gelombang_id' => $this->gel->id,
            'jenis' => 'akademik',
            'nama' => 'Tes Potensi Akademik & Minat Bakat',
            'tanggal' => now()->addWeek()->toDateString(),
            'aktif' => true,
            'urut' => 1,
        ]);

        SpmbJadwalTes::create([
            'gelombang_id' => $this->gel->id,
            'jenis' => 'btq',
            'nama' => "Baca Tulis Al-Qur'an",
            'tanggal' => now()->addWeek()->toDateString(),
            'aktif' => true,
            'urut' => 2,
        ]);

        $this->paket = SpmbPaketSoal::create([
            'judul' => 'Tes Potensi Akademik',
            'mata_pelajaran' => 'TPA',
            'durasi_menit' => 60,
            'wajib' => true,
            'aktif' => true,
            'jadwal_tes_id' => $this->jadwal->id,
            'urutan' => 1,
        ]);

        Registration::lupakanCacheJadwal();
    }

    private function panitia(): User
    {
        return User::firstOrCreate(['email' => 'panitia.peserta@uji.test'], [
            'name' => 'Panitia Peserta',
            'email' => 'panitia.peserta@uji.test',
            'password' => 'rahasia123',
            'peran' => 'panitia_spmb',
            'aktif' => true,
        ]);
    }

    private function daftar(string $nomor, string $nama, string $status, ?int $gelombangId = null, array $tambahan = []): Registration
    {
        return Registration::create(array_merge([
            'nomor' => $nomor,
            'tahun_ajaran' => '2027/2028',
            'nama_siswa' => $nama,
            'nama_wali' => 'Wali '.$nama,
            'whatsapp' => '08120000'.substr($nomor, -4),
            'jenis_kelamin' => 'P',
            'sekolah_asal' => 'SMP Uji',
            'minat_program' => 'Reguler',
            'status' => $status,
            'gelombang_id' => $gelombangId ?? $this->gel->id,
        ], $tambahan));
    }

    /** @test */
    public function peserta_dihitung_dari_status_tahap_tes_bukan_diinput_manual(): void
    {
        $this->daftar('SPMB-2027-8501', 'Aulia Rahma', 'tes');
        $this->daftar('SPMB-2027-8502', 'Bagas Pratama', 'diterima');
        $this->daftar('SPMB-2027-8503', 'Citra Belum', 'lengkapi_formulir');
        $this->daftar('SPMB-2027-8504', 'Dodi Baru', 'baru');

        $ringkas = PesertaTes::ringkas($this->gel);

        $this->assertSame(4, $ringkas['pendaftar']);
        $this->assertSame(2, $ringkas['peserta']);
        $this->assertSame(0, $ringkas['selesai']);
        $this->assertSame(2, $ringkas['belum']);
    }

    /** @test */
    public function peserta_ditempatkan_pada_hari_tes_dan_susulan_lintas_gelombang_ikut_terhitung(): void
    {
        $this->daftar('SPMB-2027-8511', 'Aulia Rahma', 'tes');
        $tuntas = $this->daftar('SPMB-2027-8512', 'Bagas Pratama', 'tes');
        $this->daftar('SPMB-2027-8513', 'Citra Belum', 'lengkapi_formulir');

        SpmbUjian::create([
            'registration_id' => $tuntas->id,
            'paket_id' => $this->paket->id,
            'status' => 'selesai',
            'skor' => 80,
            'jawaban' => '{}',
            'mulai_pada' => now()->subHour(),
            'selesai_pada' => now(),
        ]);

        // Peserta dari gelombang lain yang dipindah ke jadwal gelombang ini (tes susulan).
        $lain = SpmbGelombang::create([
            'tahun_ajaran' => '2027/2028', 'nama' => 'Gelombang 2', 'urut' => 2, 'aktif' => true,
        ]);
        $this->daftar('SPMB-2027-8514', 'Eka Susulan', 'tes', $lain->id, [
            'keputusan_terlewat' => 'ikut_berikutnya',
            'tes_ikut_jadwal_id' => $this->jadwal->id,
        ]);

        $hari = PesertaTes::perHari($this->gel);

        $this->assertCount(1, $hari);
        $this->assertSame(now()->addWeek()->toDateString(), $hari[0]['tanggal']);
        $this->assertSame(3, $hari[0]['peserta']->count());
        $this->assertSame(1, $hari[0]['selesai']);
        $this->assertSame(1, $hari[0]['susulan']->count());
        $this->assertSame('Eka Susulan', $hari[0]['susulan']->first()->nama_siswa);
    }

    /** @test */
    public function pendaftar_tanpa_gelombang_ikut_terhitung_bila_gelombang_ini_yang_efektif(): void
    {
        // Data lama: sudah masuk tahap tes tetapi gelombang_id belum pernah diisi.
        $this->daftar('SPMB-2027-8515', 'Fajar Tanpa Gelombang', 'tes', null);

        $ringkas = PesertaTes::ringkas($this->gel);

        $this->assertSame(1, $ringkas['pendaftar']);
        $this->assertSame(1, $ringkas['peserta']);

        // Gelombang lain pada tahun ajaran yang sama TIDAK ikut menghitungnya.
        $lain = SpmbGelombang::create([
            'tahun_ajaran' => '2027/2028', 'nama' => 'Gelombang 3', 'urut' => 3, 'aktif' => true,
        ]);
        $this->assertSame(0, PesertaTes::ringkas($lain)['peserta']);
    }

    /** @test */
    public function halaman_peserta_menampilkan_angka_daftar_peserta_dan_tahapan(): void
    {
        $this->daftar('SPMB-2027-8521', 'Aulia Rahma', 'tes');
        $this->daftar('SPMB-2027-8522', 'Citra Belum', 'lengkapi_formulir');

        $this->actingAs($this->panitia())
            ->get(SpmbGelombangResource::getUrl('peserta', ['record' => $this->gel]))
            ->assertOk()
            ->assertSee('Peserta & hari tes')
            ->assertSee('Peserta tes')
            ->assertSee('Aulia Rahma')
            ->assertSee('SPMB-2027-8521')
            ->assertSee('Tes Potensi Akademik & Minat Bakat')
            ->assertSee('1 peserta')
            ->assertDontSee('Citra Belum');
    }

    /** @test */
    public function daftar_gelombang_menampilkan_kolom_peserta_tes(): void
    {
        $this->daftar('SPMB-2027-8531', 'Aulia Rahma', 'tes');

        $this->actingAs($this->panitia())
            ->get(SpmbGelombangResource::getUrl('index'))
            ->assertOk()
            ->assertSee('Peserta tes')
            ->assertSee('Peserta & hari tes');
    }

    /** @test */
    public function daftar_pendaftaran_bisa_disaring_per_gelombang_lewat_url(): void
    {
        $this->daftar('SPMB-2027-8551', 'Peserta Gelombang Satu', 'tes');
        $this->daftar('SPMB-2027-8552', 'Peserta Tanpa Gelombang', 'tes', null);
        $lain = SpmbGelombang::create([
            'tahun_ajaran' => '2027/2028', 'nama' => 'Gelombang 9', 'urut' => 9, 'aktif' => true,
        ]);
        $this->daftar('SPMB-2027-8553', 'Peserta Gelombang Lain', 'tes', $lain->id);

        $this->actingAs($this->panitia())
            ->get(SpmbGelombangResource::getUrl('index')) // memastikan halaman hidup
            ->assertOk();

        $this->actingAs($this->panitia())
            ->get('/kelola/pendaftaran-spmb?tab=tes&gelombang='.$this->gel->id)
            ->assertOk()
            ->assertSee('Peserta Gelombang Satu')
            ->assertSee('Peserta Tanpa Gelombang')
            ->assertSee('saringan gelombang aktif')
            ->assertDontSee('Peserta Gelombang Lain');
    }

    /** @test */
    public function formulir_yang_diserahkan_panitia_langsung_masuk_daftar_peserta(): void
    {
        $r = $this->daftar('SPMB-2027-8541', 'Aulia Rahma', 'lengkapi_formulir');

        $this->actingAs($this->panitia())
            ->post(route('kelola.formulir.simpan', $r), array_merge([
                'aksi' => 'serahkan',
                'nama_panggilan' => 'Aulia',
                'nisn' => '1234567890',
                'nik' => '6201010101018541',
                'tempat_lahir' => 'Sampit',
                'tanggal_lahir' => '2011-04-12',
                'golongan_darah' => 'O',
                'suku_bangsa' => 'Dayak',
                'anak_ke' => 2,
                'dari_bersaudara' => 3,
                'alamat_jalan' => 'Jalan Uji 1',
                'kelurahan' => 'Ketapang',
                'kecamatan' => 'Mentawa Baru',
                'alamat_ortu' => 'Jalan Uji 1, Sampit',
                'ayah_nama' => 'Bapak Uji',
                'ayah_ttl' => 'Sampit, 1 Januari 1980',
                'ayah_pendidikan' => 'SMA',
                'ayah_pekerjaan' => 'Pedagang',
                'ayah_penghasilan' => '2-5jt',
                'ayah_telepon' => '081200008541',
                'ibu_nama' => 'Ibu Uji',
                'ibu_ttl' => 'Sampit, 2 Februari 1983',
                'ibu_pendidikan' => 'SMA',
                'ibu_pekerjaan' => 'Ibu rumah tangga',
                'ibu_penghasilan' => '<2jt',
                'ibu_telepon' => '081200008542',
            ], ['foto' => \Illuminate\Http\UploadedFile::fake()->image('foto.jpg', 300, 400)]));

        $this->assertSame('tes', $r->fresh()->status);
        $this->assertSame(1, PesertaTes::ringkas($this->gel)['peserta']);
        $this->assertSame(1, PesertaTes::perHari($this->gel)[0]['peserta']->count());
    }
}
