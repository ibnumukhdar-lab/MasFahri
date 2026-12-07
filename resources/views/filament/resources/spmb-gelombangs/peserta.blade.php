<x-filament-panels::page>
@php
    $warnaStatus = [
        'Sedang dibuka' => ['#d1fae5', '#047857'],
        'Belum dibuka' => ['#dbeafe', '#1d4ed8'],
        'Pendaftaran ditutup' => ['#fef3c7', '#92400e'],
        'Tidak aktif' => ['#e5e7eb', '#374151'],
    ];
    [$bgStatus, $fgStatus] = $warnaStatus[$g->status_label] ?? ['#eef4fb', '#1f3a5f'];

    $hariIni = now()->toDateString();
@endphp

<div class="pg">
<style>
.pg{max-width:1100px;font-size:13px;color:#0f172a}
.pg *{box-sizing:border-box}
.pg-kepala{position:relative;overflow:hidden;border-radius:18px;padding:20px 22px;color:#fff;
  background:linear-gradient(135deg,#152a45 0%,#1f3a5f 55%,#2b5288 100%);box-shadow:0 8px 22px rgba(21,42,69,.16)}
.pg-kepala:after{content:"";position:absolute;right:-70px;top:-90px;width:230px;height:230px;border-radius:50%;
  background:radial-gradient(circle,rgba(253,209,0,.16),transparent 70%)}
.pg-kicker{font-size:11px;font-weight:800;letter-spacing:.14em;text-transform:uppercase;color:#fdd100}
.pg-kepala h1{margin:6px 0 4px;font-size:22px;font-weight:800;line-height:1.25}
.pg-meta{display:flex;flex-wrap:wrap;gap:8px;margin-top:12px;position:relative;z-index:1}
.pg-chip{display:inline-flex;align-items:center;gap:6px;background:rgba(255,255,255,.13);
  border:1px solid rgba(255,255,255,.22);border-radius:999px;padding:5px 11px;font-size:11.5px;font-weight:600;color:#eaf1fa}
.pg-chip.status{background:{{ $bgStatus }};border-color:{{ $bgStatus }};color:{{ $fgStatus }}}

/* alur pendaftar -> formulir -> peserta */
.pg-alur{display:flex;flex-wrap:wrap;align-items:center;gap:8px;margin-top:16px;position:relative;z-index:1}
.pg-alur-langkah{display:flex;align-items:center;gap:8px;background:rgba(255,255,255,.10);
  border:1px solid rgba(255,255,255,.18);border-radius:12px;padding:8px 12px}
.pg-alur-langkah b{display:block;font-size:17px;font-weight:800;line-height:1.1}
.pg-alur-langkah span{font-size:10.5px;font-weight:700;letter-spacing:.04em;text-transform:uppercase;color:#c3d4ea}
.pg-alur-panah{color:#fdd100;font-size:16px;font-weight:800}

.pg-ubin{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;margin-top:14px}
.pg-kubi{background:#fff;border:1px solid #e6edf5;border-radius:13px;padding:12px 14px;box-shadow:0 1px 2px rgba(16,24,40,.04)}
.pg-kubi b{display:block;font-size:10.5px;font-weight:800;letter-spacing:.05em;text-transform:uppercase;color:#8494a7}
.pg-kubi strong{display:block;font-size:22px;font-weight:800;margin-top:4px;color:#14273d;font-variant-numeric:tabular-nums}
.pg-kubi small{display:block;margin-top:2px;font-size:11px;color:#93a4b8}

.pg-catatan{display:flex;gap:9px;align-items:flex-start;margin-top:14px;background:#eff6ff;border:1px solid #bfdbfe;
  border-radius:12px;padding:10px 13px;font-size:12px;color:#1d4ed8;line-height:1.55}

.pg-hari{background:#fff;border:1px solid #e6edf5;border-radius:16px;margin-top:14px;overflow:hidden;
  box-shadow:0 1px 2px rgba(16,24,40,.04)}
.pg-hari-kepala{display:flex;flex-wrap:wrap;gap:10px;align-items:center;justify-content:space-between;
  padding:13px 16px;border-bottom:1px solid #eef3f9;background:#fbfdff}
.pg-hari-judul{display:flex;align-items:center;gap:10px;min-width:0}
.pg-hari-ikon{width:34px;height:34px;border-radius:10px;flex:none;display:grid;place-items:center;
  background:#eef4fb;color:#1f3a5f;font-weight:800;font-size:12px}
.pg-hari-judul h2{margin:0;font-size:14px;font-weight:800;color:#243b53}
.pg-hari-judul p{margin:2px 0 0;font-size:11.5px;color:#5b7691}
.pg-tahap{display:flex;flex-wrap:wrap;gap:5px;margin-top:5px}
.pg-tahap span{font-size:10.5px;font-weight:700;background:#eef4fb;color:#1f3a5f;border-radius:999px;padding:2px 8px}
.pg-hari-kanan{display:flex;flex-wrap:wrap;gap:8px;align-items:center}
.pg-angka{font-size:12px;font-weight:800;border-radius:999px;padding:5px 11px;background:#ecfdf5;color:#047857}
.pg-angka.nol{background:#fef3c7;color:#92400e}
.pg-bar{height:8px;border-radius:999px;background:#eef3f9;overflow:hidden;margin:0 16px 10px}
.pg-bar i{display:block;height:100%;background:linear-gradient(90deg,#1f3a5f,#2b5288)}

.pg-tabel{width:100%;border-collapse:collapse;table-layout:fixed}
.pg-tabel td,.pg-tabel th{overflow-wrap:anywhere}
.pg-tabel .sub-hp{display:none}
.pg-tabel th{font-size:10.5px;font-weight:800;letter-spacing:.05em;text-transform:uppercase;color:#8494a7;
  text-align:left;padding:7px 16px;border-bottom:1px solid #eef3f9;background:#fff}
.pg-tabel td{padding:8px 16px;border-bottom:1px solid #f3f6fa;font-size:12.5px;color:#243b53;vertical-align:top}
.pg-tabel tr:last-child td{border-bottom:0}
.pg-tabel a{color:#1f3a5f;font-weight:700;text-decoration:none}
.pg-tabel a:hover{text-decoration:underline}
.pg-tabel .nomor{font-size:11.5px;color:#5b7691;font-weight:600;white-space:nowrap}
.pg-tabel .progres{white-space:nowrap;font-size:11.5px;font-weight:700;color:#5b7691}
.pg-tabel .progres.ok{color:#047857}
.pg-tabel .badge{display:inline-block;font-size:10.5px;font-weight:800;border-radius:999px;padding:2px 8px;
  background:#eef4fb;color:#1f3a5f;white-space:nowrap}
.pg-tabel .badge.susulan{background:#fef3c7;color:#92400e}

.pg-kosong{padding:22px 16px;text-align:center;color:#8494a7;font-size:12px}

.pg-aksi{display:flex;flex-wrap:wrap;gap:8px;padding:11px 16px;border-top:1px solid #eef3f9;background:#fbfdff}
.pg-aksi a{display:inline-flex;align-items:center;gap:6px;font-size:11.5px;font-weight:700;text-decoration:none;
  border-radius:10px;padding:7px 12px;border:1px solid #dfe7f1;color:#1f3a5f;background:#fff}
.pg-aksi a.utama{background:#1f3a5f;border-color:#1f3a5f;color:#fff}

.pg-kaki{display:flex;flex-wrap:wrap;gap:8px;margin-top:16px}
.pg-kaki a{display:inline-flex;align-items:center;gap:7px;font-size:12.5px;font-weight:700;text-decoration:none;
  border-radius:11px;padding:10px 15px;border:1px solid #dfe7f1;color:#1f3a5f;background:#fff}
.pg-kaki a.utama{background:#1f3a5f;border-color:#1f3a5f;color:#fff}

@media(min-width:760px){
  .pg-ubin{grid-template-columns:repeat(4,minmax(0,1fr))}
}
@media(max-width:600px){
  .pg-kepala{padding:16px 15px}
  .pg-kepala h1{font-size:19px}
  .pg-tabel th:nth-child(3),.pg-tabel td:nth-child(3){display:none}
  .pg-tabel th:nth-child(2),.pg-tabel td:nth-child(2){display:none}
  .pg-tabel th:nth-child(1),.pg-tabel td:nth-child(1){width:36%}
  .pg-tabel th:nth-child(4),.pg-tabel td:nth-child(4){width:30%}
  .pg-tabel th:nth-child(5),.pg-tabel td:nth-child(5){width:34%}
  .pg-tabel th,.pg-tabel td{padding-left:10px;padding-right:10px}
  .pg-tabel .badge{white-space:normal;font-size:10px;padding:2px 6px;line-height:1.35}
  .pg-tabel .sub-hp{display:block;font-size:10.5px;color:#5b7691;font-weight:600;margin-top:1px}
}
</style>

  {{-- ============ kepala ============ --}}
  <div class="pg-kepala">
    <div class="pg-kicker">Gelombang SPMB · {{ $g->tahun_ajaran }}</div>
    <h1>{{ $g->nama }}</h1>
    <div class="pg-meta">
      <span class="pg-chip status">{{ $g->status_label }}</span>
      <span class="pg-chip">Pendaftaran {{ $g->rentang_label }}</span>
      @if (! $g->aktif)
        <span class="pg-chip">Disembunyikan dari situs</span>
      @endif
    </div>

    {{-- alur: pendaftar → formulir lengkap → peserta tes --}}
    <div class="pg-alur">
      <div class="pg-alur-langkah"><span>Pendaftar</span><b>{{ $ringkas['pendaftar'] }}</b></div>
      <span class="pg-alur-panah">→</span>
      <div class="pg-alur-langkah"><span>Formulir lengkap</span><b>{{ $ringkas['formulir_lengkap'] }}</b></div>
      <span class="pg-alur-panah">→</span>
      <div class="pg-alur-langkah"><span>Peserta tes</span><b>{{ $ringkas['peserta'] }}</b></div>
    </div>
  </div>

  {{-- ============ angka ============ --}}
  <div class="pg-ubin">
    <div class="pg-kubi"><b>Pendaftar gelombang</b><strong>{{ $ringkas['pendaftar'] }}</strong><small>semua status</small></div>
    <div class="pg-kubi"><b>Formulir lengkap</b><strong>{{ $ringkas['formulir_lengkap'] }}</strong><small>sudah diserahkan</small></div>
    <div class="pg-kubi"><b>Peserta tes</b><strong>{{ $ringkas['peserta'] }}</strong><small>masuk tahap tes</small></div>
    <div class="pg-kubi"><b>Selesai CBT</b><strong>{{ $ringkas['selesai'] }}</strong><small>{{ $ringkas['belum'] }} belum selesai</small></div>
  </div>

  <div class="pg-catatan">
    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="flex:none;margin-top:1px"><circle cx="12" cy="12" r="9"/><path d="M12 10.5v6M12 7.6v.1"/></svg>
    <span><b>Tidak perlu mendaftarkan peserta secara manual.</b> Pendaftar otomatis menjadi <b>peserta tes</b> begitu formulirnya diserahkan (oleh wali sendiri atau dibantu panitia) — statusnya pindah ke <b>Tahap tes</b>. Halaman ini membaca data itu dan menempatkan tiap peserta pada hari tesnya.</span>
  </div>

  {{-- ============ per hari tes ============ --}}
  @forelse ($hari as $blok)
    @php
      $tanggal = $blok['tanggal'];
      $lewat = $tanggal && $tanggal < $hariIni;
      $kini = $tanggal && $tanggal === $hariIni;
      $labelHari = $tanggal
          ? \Illuminate\Support\Carbon::parse($tanggal)->locale('id')->translatedFormat('l, j F Y')
          : 'Tanggal menyusul';
      $jumlah = $blok['peserta']->count();
      $persenSelesai = $jumlah > 0 ? (int) round(100 * $blok['selesai'] / $jumlah) : 0;
      $idsKartu = $blok['peserta']->pluck('id')->implode(',');
      $ditetapkan = $blok['peserta']->whereNotNull('jadwal_tes_id')->count();
      $paketTertaut = \App\Models\SpmbPaketSoal::query()
          ->whereIn('jadwal_tes_id', $blok['jadwal']->pluck('id'))
          ->where('aktif', true)
          ->count();
    @endphp

    <div class="pg-hari">
      <div class="pg-hari-kepala">
        <div class="pg-hari-judul">
          <div class="pg-hari-ikon">
            @if ($tanggal && \Illuminate\Support\Carbon::parse($tanggal)->diffInDays(now()) < 1 && $kini)
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
            @else
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3.5" y="5" width="17" height="15.5" rx="2.5"/><path d="M8 3v4M16 3v4M3.5 10h17"/></svg>
            @endif
          </div>
          <div>
            <h2>{{ $labelHari }}</h2>
            <p>{{ $kini ? 'Hari tes hari ini' : ($lewat ? 'Sudah lewat' : 'Hari tes mendatang') }}</p>
            <div class="pg-tahap">
              @foreach ($blok['jadwal'] as $tahap)
                <span>{{ $tahap->nama }}@if ($tahap->jamLabel()) · {{ $tahap->jamLabel() }}@endif</span>
              @endforeach
            </div>
          </div>
        </div>
        <div class="pg-hari-kanan">
          <span class="pg-angka {{ $jumlah > 0 ? '' : 'nol' }}">{{ $jumlah }} peserta</span>
        </div>
      </div>

      @if ($jumlah > 0)
        <div class="pg-bar"><i style="width:{{ $persenSelesai }}%"></i></div>
        <div class="pg-aksi" style="border-top:0;background:#fff;padding-top:0">
          <span style="font-size:11.5px;font-weight:700;color:#5b7691">{{ $blok['selesai'] }} sudah selesai CBT · {{ $blok['belum'] }} belum selesai @if ($ditetapkan > 0)· {{ $ditetapkan }} hari ditetapkan panitia @endif</span>
        </div>
      @endif

      @if ($jumlah > 0 && $paketTertaut === 0)
        <div class="pg-catatan" style="margin:0 16px 12px;background:#fffbe8;border-color:#f3d27a;color:#8a6d00">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="flex:none;margin-top:1px"><path d="M12 4.5l9 15H3z"/><path d="M12 10v4M12 16.6v.1"/></svg>
          <span><b>Belum ada paket soal CBT yang ditautkan ke hari tes ini.</b> Peserta belum bisa membuka tes pada hari tersebut — tautkan paket ke jadwal ini di menu <b>Paket Soal CBT</b>.</span>
        </div>
      @endif

      @if ($jumlah === 0)
        <div class="pg-kosong">
          Belum ada peserta di hari tes ini.<br>
          Peserta otomatis muncul setelah formulir pendaftar diserahkan (status → Tahap tes).
        </div>
      @else
        <table class="pg-tabel">
          <thead>
            <tr>
              <th>Nama peserta</th>
              <th>Nomor pendaftaran</th>
              <th>Sekolah asal</th>
              <th>Progres CBT</th>
              <th>Status tes</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($blok['peserta'] as $peserta)
              @php $progres = \App\Filament\Resources\SpmbGelombangs\Pages\PesertaGelombang::progresTeks($peserta); @endphp
              <tr>
                <td>
                  <a href="{{ \App\Filament\Resources\Registrations\RegistrationResource::getUrl('view', ['record' => $peserta]) }}">{{ $peserta->nama_siswa }}</a>
                  @if ($peserta->jadwal_tes_id)
                    <span class="badge" style="background:#dcfce7;color:#047857">hari ditetapkan</span>
                  @endif
                  <span class="sub-hp">{{ $peserta->nomor }}{{ $peserta->sekolah_asal ? ' · '.$peserta->sekolah_asal : '' }}</span>
                  @if ($peserta->gelombang_id && (int) $peserta->gelombang_id !== (int) $g->id)
                    <span class="badge susulan">susulan dari {{ $peserta->gelombang?->nama ?? 'gelombang lain' }}</span>
                  @endif
                </td>
                <td class="nomor">{{ $peserta->nomor }}</td>
                <td>{{ $peserta->sekolah_asal ?: '—' }}</td>
                <td class="progres {{ $peserta->tuntasTesGelombang() ? 'ok' : '' }}">{{ $progres }}</td>
                <td><span class="badge">{{ $peserta->status_tes }}</span></td>
              </tr>
            @endforeach
          </tbody>
        </table>
      @endif

      <div class="pg-aksi">
        @if ($jumlah > 0)
          <a class="utama" target="_blank" rel="noopener"
             href="{{ route('kartu-peserta.banyak', ['ids' => $idsKartu]) }}">
            Cetak kartu {{ min($jumlah, 60) }} peserta hari ini
          </a>
        @endif
        <a href="{{ \App\Filament\Resources\SpmbGelombangs\SpmbGelombangResource::getUrl('edit', ['record' => $g]) }}">
          Atur hari tes &amp; tahapan
        </a>
      </div>
    </div>
  @empty
    <div class="pg-hari">
      <div class="pg-kosong">
        <b>Belum ada hari tes pada gelombang ini.</b><br>
        Tambahkan hari tes (tanggal + tahapan) supaya peserta punya jadwal.
      </div>
      <div class="pg-aksi">
        <a class="utama" href="{{ \App\Filament\Resources\SpmbGelombangs\SpmbGelombangResource::getUrl('edit', ['record' => $g]) }}">
          Atur hari tes &amp; tahapan
        </a>
      </div>
    </div>
  @endforelse

  {{-- ============ aksi bawah ============ --}}
  <div class="pg-kaki">
    <a class="utama" href="{{ \App\Filament\Resources\SpmbGelombangs\SpmbGelombangResource::getUrl('edit', ['record' => $g]) }}">
      Atur hari tes & tahapan
    </a>
    <a href="{{ \App\Filament\Resources\Registrations\RegistrationResource::getUrl('index', ['tab' => 'tes', 'gelombang' => $g->id]) }}">
      Daftar peserta di menu Pendaftaran SPMB
    </a>
    <a href="{{ \App\Filament\Resources\SpmbGelombangs\SpmbGelombangResource::getUrl('index') }}">
      Kembali ke daftar gelombang
    </a>
  </div>
</div>
</x-filament-panels::page>
