<x-filament-panels::page>
@php
    $warnaStatus = [
        'baru' => ['#fef3c7', '#92400e'],
        'dihubungi' => ['#e2e8f0', '#334155'],
        'lengkapi_formulir' => ['#dbeafe', '#1d4ed8'],
        'tes' => ['#ede9fe', '#6d28d9'],
        'diterima' => ['#d1fae5', '#047857'],
        'ditolak' => ['#fee2e2', '#b91c1c'],
    ];
    [$bgStatus, $fgStatus] = $warnaStatus[$r->status] ?? ['#eef4fb', '#1f3a5f'];

    $baris = fn (array $kolom) => collect($kolom)->map(fn ($k) => [
        'label' => \App\Support\KelengkapanFormulir::label($k),
        'nilai' => \App\Support\KelengkapanFormulir::nilai($formulir, $k),
    ])->all();

    $kelompok = [
        ['Biodata siswa', $ringkas['pribadi'], count($pribadi), $baris($pribadi)],
        ['Data ayah', $ringkas['ayah'], count($ayah), $baris($ayah)],
        ['Data ibu', $ringkas['ibu'], count($ibu), $baris($ibu)],
    ];
@endphp

<div class="kl">
<style>
.kl{max-width:1000px;font-size:13px;color:#0f172a}
.kl *{box-sizing:border-box}
.kl-kepala{position:relative;overflow:hidden;border-radius:18px;padding:20px 22px;color:#fff;
  background:linear-gradient(135deg,#152a45 0%,#1f3a5f 55%,#2b5288 100%);box-shadow:0 8px 22px rgba(21,42,69,.16)}
.kl-kepala:after{content:"";position:absolute;right:-70px;top:-80px;width:220px;height:220px;border-radius:50%;
  background:radial-gradient(circle,rgba(253,209,0,.16),transparent 70%)}
.kl-nomor{font-size:11px;font-weight:800;letter-spacing:.14em;text-transform:uppercase;color:#fdd100}
.kl-kepala h1{margin:6px 0 4px;font-size:22px;font-weight:800;line-height:1.25}
.kl-meta{display:flex;flex-wrap:wrap;gap:8px;margin-top:12px;position:relative;z-index:1}
.kl-chip{display:inline-flex;align-items:center;gap:6px;background:rgba(255,255,255,.13);
  border:1px solid rgba(255,255,255,.22);border-radius:999px;padding:5px 11px;font-size:11.5px;font-weight:600;color:#eaf1fa}
.kl-chip.status{background:{{ $bgStatus }};border-color:{{ $bgStatus }};color:{{ $fgStatus }}}
.kl-bar{margin-top:16px;height:10px;border-radius:999px;background:rgba(255,255,255,.18);overflow:hidden;position:relative;z-index:1}
.kl-bar i{display:block;height:100%;border-radius:999px;background:linear-gradient(90deg,#fdd100,#ffdf6b);
  width:{{ $ringkas['persen'] }}%}
.kl-bar-teks{display:flex;justify-content:space-between;gap:10px;margin-top:6px;font-size:11.5px;color:#c3d4ea;position:relative;z-index:1}

.kl-kubis{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;margin-top:14px}
.kl-kubi{background:#fff;border:1px solid #e6edf5;border-radius:13px;padding:12px 14px;box-shadow:0 1px 2px rgba(16,24,40,.04)}
.kl-kubi b{display:block;font-size:10.5px;font-weight:800;letter-spacing:.05em;text-transform:uppercase;color:#8494a7}
.kl-kubi strong{display:block;font-size:20px;font-weight:800;margin-top:4px;color:#14273d;font-variant-numeric:tabular-nums}
.kl-kubi strong small{font-size:12px;font-weight:600;color:#93a4b8}
.kl-kubi .ok{color:#047857}

.kl-kartu{background:#fff;border:1px solid #e6edf5;border-radius:16px;margin-top:14px;overflow:hidden;box-shadow:0 1px 2px rgba(16,24,40,.04)}
.kl-judul{display:flex;align-items:center;justify-content:space-between;gap:8px;padding:12px 16px;border-bottom:1px solid #eef3f9;background:#fbfdff}
.kl-judul h2{margin:0;font-size:13.5px;font-weight:700;color:#243b53}
.kl-judul span{font-size:11.5px;font-weight:700;color:#5b7691}
.kl-isi{padding:6px 16px 14px}
.kl-baris{display:flex;gap:12px;align-items:baseline;padding:8px 0;border-top:1px solid #f3f6fa}
.kl-baris:first-child{border-top:0}
.kl-lbl{flex:0 0 42%;font-size:12px;color:#8494a7}
.kl-nil{flex:1;min-width:0;font-size:12.5px;font-weight:600;color:#243b53;word-break:break-word}
.kl-nil.kosong{color:#b91c1c;font-weight:600}
.kl-nil.kosong:before{content:"belum diisi";font-size:11px;font-weight:700;background:#fee2e2;color:#b91c1c;
  border-radius:999px;padding:1px 8px}

.kl-foto{display:flex;gap:14px;align-items:flex-start;padding:14px 16px}
.kl-bingkai{width:99px;height:132px;flex:none;border-radius:10px;overflow:hidden;border:1px solid #e6edf5;
  background:linear-gradient(#fff8f8,#ffeded);display:grid;place-items:center}
.kl-bingkai img{width:100%;height:100%;object-fit:cover;display:block}
.kl-bingkai .kosong-teks{font-size:10.5px;font-weight:700;color:#b91c1c;text-align:center;padding:6px}
.kl-foto-ket{font-size:12px;color:#5b7691;line-height:1.55}
.kl-foto-ket b{display:block;font-size:12.5px;color:#243b53;margin-bottom:3px}

.kl-kurang{display:flex;flex-wrap:wrap;gap:6px;padding:12px 16px 16px}
.kl-kurang b{display:block;width:100%;font-size:11.5px;color:#8494a7;font-weight:700;margin-bottom:2px}
.kl-tag{font-size:11px;font-weight:700;background:#fef3c7;color:#92400e;border-radius:999px;padding:3px 9px}

.kl-aksi{display:flex;flex-wrap:wrap;gap:8px;margin-top:14px}
.kl-aksi a{display:inline-flex;align-items:center;gap:7px;font-size:12.5px;font-weight:700;text-decoration:none;
  border-radius:11px;padding:10px 15px;border:1px solid #dfe7f1;color:#1f3a5f;background:#fff}
.kl-aksi a.utama{background:#1f3a5f;border-color:#1f3a5f;color:#fff}

@media(min-width:720px){
  .kl-kubis{grid-template-columns:repeat(4,minmax(0,1fr))}
}
@media(max-width:560px){
  .kl-kepala{padding:16px 15px}
  .kl-kepala h1{font-size:19px}
  .kl-lbl{flex-basis:46%}
}
</style>

  {{-- ============ kepala ============ --}}
  <div class="kl-kepala">
    <div class="kl-nomor">{{ $r->nomor }}</div>
    <h1>{{ $r->nama_siswa }}</h1>
    <div class="kl-meta">
      <span class="kl-chip status">{{ \App\Models\Registration::STATUS[$r->status] ?? $r->status }}</span>
      <span class="kl-chip">{{ $r->minat_program ?: 'Jalur belum dipilih' }}</span>
      <span class="kl-chip">{{ $r->tahun_ajaran ?: 'Tahun ajaran —' }}</span>
      @if ($r->gelombang)
        <span class="kl-chip">{{ $r->gelombang->nama }}</span>
      @endif
      <span class="kl-chip">WA {{ $r->whatsapp ?: '—' }}</span>
    </div>
    <div class="kl-bar"><i></i></div>
    <div class="kl-bar-teks">
      <span>Formulir {{ $ringkas['isi'] }} dari {{ $ringkas['total'] }} kolom terisi</span>
      <span>{{ $ringkas['persen'] }}%</span>
    </div>
  </div>

  {{-- ============ ringkasan ============ --}}
  <div class="kl-kubis">
    @foreach ([
        ['Biodata siswa', $ringkas['pribadi'], count($pribadi)],
        ['Data ayah', $ringkas['ayah'], count($ayah)],
        ['Data ibu', $ringkas['ibu'], count($ibu)],
        ['Pas foto', $ringkas['adaFoto'] ? 1 : 0, 1],
    ] as [$judul, $isi, $bobot])
      <div class="kl-kubi">
        <b>{{ $judul }}</b>
        <strong class="{{ $isi === $bobot ? 'ok' : '' }}">{{ $isi }}<small> / {{ $bobot }}</small></strong>
      </div>
    @endforeach
  </div>

  {{-- ============ foto ============ --}}
  <div class="kl-kartu">
    <div class="kl-judul"><h2>Pas foto latar merah</h2>
      <span>{{ $ringkas['adaFoto'] ? 'ada' : 'belum diunggah' }}</span></div>
    <div class="kl-foto">
      <div class="kl-bingkai">
        @if ($ringkas['adaFoto'])
          <a href="{{ $formulir->foto_url }}" target="_blank" rel="noopener">
            <img src="{{ $formulir->foto_url }}" alt="Pas foto {{ $r->nama_siswa }}">
          </a>
        @else
          <span class="kosong-teks">Belum ada foto</span>
        @endif
      </div>
      <div class="kl-foto-ket">
        <b>Ukuran 3 × 4, latar merah</b>
        @if ($formulir?->terkirim_pada)
          Formulir diserahkan {{ $formulir->terkirim_pada->locale('id')->translatedFormat('j F Y · H.i') }}.
        @elseif ($formulir?->disimpan_pada)
          Masih draf — terakhir disimpan {{ $formulir->disimpan_pada->locale('id')->translatedFormat('j F Y · H.i') }}.
        @else
          Pendaftar belum mulai mengisi formulir.
        @endif
      </div>
    </div>
  </div>

  {{-- ============ kelompok isian ============ --}}
  @foreach ($kelompok as [$judulKel, $isiKel, $bobotKel, $daftarBaris])
    <div class="kl-kartu">
      <div class="kl-judul">
        <h2>{{ $judulKel }}</h2>
        <span>{{ $isiKel }}/{{ $bobotKel }} terisi</span>
      </div>
      <div class="kl-isi">
        @foreach ($daftarBaris as $barisIsi)
          <div class="kl-baris">
            <div class="kl-lbl">{{ $barisIsi['label'] }}</div>
            <div class="kl-nil {{ $barisIsi['nilai'] ? '' : 'kosong' }}">{{ $barisIsi['nilai'] }}</div>
          </div>
        @endforeach
      </div>
    </div>
  @endforeach

  {{-- ============ biodata tambahan dari Area Pendaftar ============ --}}
  @if ($biodata)
    <div class="kl-kartu">
      <div class="kl-judul"><h2>Biodata tambahan (diisi di Area Pendaftar)</h2><span>13 kolom</span></div>
      <div class="kl-isi">
        @foreach ([
            'nik' => 'NIK', 'nisn' => 'NISN', 'tempat_lahir' => 'Tempat lahir',
            'tanggal_lahir' => 'Tanggal lahir', 'alamat' => 'Alamat', 'anak_ke' => 'Anak ke-',
            'jumlah_saudara' => 'Jumlah saudara', 'nama_ayah' => 'Nama ayah',
            'pekerjaan_ayah' => 'Pekerjaan ayah', 'nama_ibu' => 'Nama ibu',
            'pekerjaan_ibu' => 'Pekerjaan ibu', 'telepon_rumah' => 'Telepon rumah', 'hobi' => 'Hobi',
        ] as $kolomBio => $labelBio)
          @php $nilaiBio = filled($biodata->{$kolomBio}) ? (string) $biodata->{$kolomBio} : null; @endphp
          <div class="kl-baris">
            <div class="kl-lbl">{{ $labelBio }}</div>
            <div class="kl-nil {{ $nilaiBio ? '' : 'kosong' }}">{{ $nilaiBio }}</div>
          </div>
        @endforeach
      </div>
    </div>
  @endif

  {{-- ============ yang masih kosong ============ --}}
  @if ($ringkas['kurang'])
    <div class="kl-kartu">
      <div class="kl-judul"><h2>Yang masih kosong</h2><span>{{ count($ringkas['kurang']) }} kolom</span></div>
      <div class="kl-kurang">
        @foreach ($ringkas['kurang'] as $labelKurang)
          <span class="kl-tag">{{ $labelKurang }}</span>
        @endforeach
      </div>
    </div>
  @else
    <div class="kl-kartu">
      <div class="kl-judul"><h2>Formulir lengkap</h2><span>25/25 kolom</span></div>
      <div class="kl-kurang"><b>Semua kolom formulir sudah terisi. Siap dilanjutkan ke tahap tes.</b></div>
    </div>
  @endif

  {{-- ============ aksi ============ --}}
  <div class="kl-aksi">
    <a class="utama" href="{{ \App\Filament\Resources\Registrations\RegistrationResource::getUrl('edit', ['record' => $r]) }}">
      Ubah data pendaftar
    </a>
    <a href="{{ \App\Filament\Resources\Registrations\RegistrationResource::getUrl('view', ['record' => $r]) }}">
      Lihat detail pendaftaran
    </a>
    <a href="{{ \App\Filament\Resources\Registrations\RegistrationResource::getUrl('index') }}">
      Kembali ke daftar
    </a>
  </div>
</div>
</x-filament-panels::page>
