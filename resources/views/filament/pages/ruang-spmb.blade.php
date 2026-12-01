<x-filament-panels::page>
@php
    $RES = \App\Filament\Resources\Registrations\RegistrationResource::class;
    $STATUS = \App\Models\Registration::STATUS;

    $warnaStatus = [
        'baru'              => ['#fef3c7', '#92400e'],
        'dihubungi'         => ['#e2e8f0', '#334155'],
        'lengkapi_formulir' => ['#dbeafe', '#1d4ed8'],
        'tes'               => ['#ede9fe', '#6d28d9'],
        'diterima'          => ['#d1fae5', '#047857'],
        'ditolak'           => ['#fee2e2', '#b91c1c'],
    ];

    $ubin = [
        ['Total pendaftar', $total, 'semua tahun ajaran', $RES::getUrl(), ''],
        ['Belum terverifikasi', $status['baru'], 'perlu dicek bukti bayarnya', $RES::getUrl('index', ['tab' => 'baru']), 'warn'],
        ['Lengkapi formulir', $status['lengkapi_formulir'], 'menunggu isian pendaftar', $RES::getUrl('index', ['tab' => 'lengkapi_formulir']), ''],
        ['Tahap tes', $status['tes'], 'sudah menyerahkan formulir', $RES::getUrl('index', ['tab' => 'tes']), 'warn'],
        ['Diterima', $status['diterima'], 'sudah diputuskan panitia', $RES::getUrl('index', ['tab' => 'diterima']), 'ok'],
        ['Tidak diterima', $status['ditolak'], 'keputusan panitia', $RES::getUrl('index', ['tab' => 'ditolak']), 'bad'],
    ];
@endphp

<div class="rs">
<style>
.rs{max-width:1180px;font-size:13px;color:#0f172a}
.rs *{box-sizing:border-box}

/* ---------- kepala ---------- */
.rs-hero{position:relative;overflow:hidden;border-radius:18px;padding:22px 24px;color:#fff;
  background:linear-gradient(135deg,#152a45 0%,#1f3a5f 55%,#2b5288 100%);box-shadow:0 8px 22px rgba(21,42,69,.18)}
.rs-hero:after{content:"";position:absolute;right:-70px;top:-80px;width:240px;height:240px;border-radius:50%;
  background:radial-gradient(circle,rgba(253,209,0,.18),transparent 70%)}
.rs-kicker{font-size:11px;font-weight:800;letter-spacing:.16em;text-transform:uppercase;color:#fdd100}
.rs-hero h1{margin:7px 0 5px;font-size:clamp(21px,3.2vw,28px);font-weight:800;line-height:1.2;letter-spacing:-.01em}
.rs-hero p{margin:0;font-size:13px;color:#c3d4ea;max-width:640px;line-height:1.5}
.rs-chips{display:flex;flex-wrap:wrap;gap:8px;margin-top:15px;position:relative;z-index:1}
.rs-chip{display:inline-flex;align-items:center;gap:6px;background:rgba(255,255,255,.13);border:1px solid rgba(255,255,255,.22);
  border-radius:999px;padding:6px 12px;font-size:12px;font-weight:600;color:#eaf1fa}
.rs-chip.gold{background:#fdd100;border-color:#fdd100;color:#26313f}
.rs-chip small{font-weight:500;opacity:.85}

/* ---------- ubin angka ---------- */
.rs-ubin-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;margin-top:16px}
.rs-ubin{position:relative;display:block;text-decoration:none;color:inherit;background:#fff;border:1px solid #e6edf5;
  border-radius:14px;padding:13px 14px 12px;box-shadow:0 1px 2px rgba(16,24,40,.04);transition:border-color .15s,transform .15s,box-shadow .15s}
.rs-ubin:hover{border-color:#c9dcef;transform:translateY(-1px);box-shadow:0 6px 16px rgba(16,24,40,.07)}
.rs-ubin:before{content:"";position:absolute;left:0;top:0;bottom:0;width:3px;border-radius:14px 0 0 14px;background:#1f3a5f}
.rs-ubin.warn:before{background:#d9a300}
.rs-ubin.ok:before{background:#1f9d61}
.rs-ubin.bad:before{background:#c94a4a}
.rs-ubin b{display:block;font-size:10.5px;font-weight:800;letter-spacing:.05em;text-transform:uppercase;color:#8494a7}
.rs-ubin strong{display:block;font-size:25px;line-height:1.15;font-weight:800;color:#14273d;margin-top:5px;font-variant-numeric:tabular-nums}
.rs-ubin span{display:block;font-size:11px;color:#93a4b8;margin-top:2px;line-height:1.35}

/* ---------- dua kolom ---------- */
.rs-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-top:16px;align-items:start}
.rs-kartu{background:#fff;border:1px solid #e6edf5;border-radius:16px;box-shadow:0 1px 2px rgba(16,24,40,.04);overflow:hidden}
.rs-kepala{display:flex;align-items:center;justify-content:space-between;gap:8px;padding:13px 16px;border-bottom:1px solid #eef3f9}
.rs-kepala h2{margin:0;font-size:13.5px;font-weight:700;color:#243b53}
.rs-kepala a{font-size:11.5px;font-weight:700;color:#1f3a5f;text-decoration:none;white-space:nowrap}
.rs-kepala a:hover{text-decoration:underline}

.rs-cari-bungkus{padding:12px 16px;border-bottom:1px solid #f3f6fa;background:#fbfdff}
.rs-cari{width:100%;padding:10px 13px;border:1px solid #dfe7f1;border-radius:11px;font-size:13px;color:#0f172a;background:#fff;outline:none}
.rs-cari:focus{border-color:#1f3a5f;box-shadow:0 0 0 3px rgba(31,58,95,.10)}
.rs-hint{display:block;font-size:10.5px;color:#93a4b8;margin-top:6px}

.rs-daftar{display:flex;flex-direction:column;max-height:520px;overflow:auto}
.rs-baris{display:flex;align-items:center;gap:10px;padding:10px 16px;border-top:1px solid #f3f6fa;text-decoration:none;color:inherit}
.rs-baris:first-child{border-top:0}
.rs-baris:hover{background:#f7fbff}
.rs-ava{width:30px;height:30px;flex:none;border-radius:50%;background:#eef4fb;color:#1f3a5f;display:grid;place-items:center;font-size:11.5px;font-weight:800}
.rs-isi{min-width:0;flex:1}
.rs-isi b{display:block;font-size:12.5px;font-weight:700;color:#243b53;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.rs-isi span{display:block;font-size:10.5px;color:#93a4b8;font-variant-numeric:tabular-nums;margin-top:1px}
.rs-badge{font-size:10.5px;font-weight:800;padding:3px 9px;border-radius:999px;white-space:nowrap}
.rs-kosong{padding:22px 16px;text-align:center;font-size:12px;color:#93a4b8;line-height:1.6}

/* ---------- pintasan fitur ---------- */
.rs-pintasan{display:grid;grid-template-columns:1fr 1fr;gap:8px;padding:12px}
.rs-pintasan a{display:flex;gap:9px;align-items:flex-start;padding:10px 11px;border:1px solid #edf2f8;border-radius:11px;
  background:#fbfdff;text-decoration:none;color:inherit;transition:border-color .15s,background .15s,transform .15s}
.rs-pintasan a:hover{border-color:#cddff0;background:#f5faff;transform:translateY(-1px)}
.rs-ikon{width:29px;height:29px;flex:none;border-radius:9px;background:#eef4fb;color:#1f3a5f;display:grid;place-items:center}
.rs-ikon svg{width:15px;height:15px}
.rs-pintasan b{display:block;font-size:12.5px;font-weight:700;color:#243b53;line-height:1.25}
.rs-pintasan span{display:block;font-size:10.5px;color:#8494a7;margin-top:2px;line-height:1.35}
.rs-angka{display:inline-block;margin-left:5px;background:#fdecec;color:#b91c1c;font-size:10px;font-weight:800;
  border-radius:999px;padding:1px 6px;vertical-align:1px}

@media(max-width:1000px){.rs-grid{grid-template-columns:1fr}}
@media(min-width:700px){
  .rs-ubin-grid{grid-template-columns:repeat(3,minmax(0,1fr))}
}
@media(min-width:1080px){
  .rs-ubin-grid{grid-template-columns:repeat(6,minmax(0,1fr))}
  .rs-pintasan{grid-template-columns:1fr 1fr}
}
@media(max-width:560px){
  .rs-hero{padding:18px 16px;border-radius:15px}
  .rs-ubin strong{font-size:22px}
  .rs-pintasan{grid-template-columns:1fr}
  .rs-ubin{padding:11px 12px 10px}
  .rs-baris{padding:10px 12px}
}
</style>

  {{-- ======================= kepala ======================= --}}
  <div class="rs-hero">
    <div class="rs-kicker">Penerimaan Murid Baru</div>
    <h1>Ruang Panitia SPMB</h1>
    <p>Semua pekerjaan SPMB ada di sini: cari peserta, verifikasi pembayaran, pantau tes, dan tetapkan keputusan.</p>
    <div class="rs-chips">
      @if ($gelombang)
        <span class="rs-chip gold">{{ $gelombang->nama }} · {{ $gelombang->status_label }}</span>
        <span class="rs-chip"><small>Pendaftaran</small> {{ $gelombang->rentang_label }}</span>
      @else
        <span class="rs-chip">Belum ada gelombang aktif</span>
      @endif
      @if ($hariTes)
        <span class="rs-chip"><small>Hari tes</small>
          {{ $hariTes['tanggal']?->locale('id')->translatedFormat('j F Y') }}
        </span>
      @endif
      <span class="rs-chip"><small>Masuk hari ini</small> {{ $hariIni }} pendaftar</span>
    </div>
  </div>

  {{-- ======================= angka ======================= --}}
  <div class="rs-ubin-grid">
    @foreach ($ubin as [$label, $angka, $ket, $tautan, $kelas])
      <a href="{{ $tautan }}" class="rs-ubin {{ $kelas }}">
        <b>{{ $label }}</b>
        <strong>{{ number_format((int) $angka, 0, ',', '.') }}</strong>
        <span>{{ $ket }}</span>
      </a>
    @endforeach
  </div>

  <div class="rs-grid">
    {{-- ======================= pencarian + daftar ======================= --}}
    <div class="rs-kartu">
      <div class="rs-kepala">
        <h2>Data peserta</h2>
        <a href="{{ $RES::getUrl() }}">Buka semua pendaftar →</a>
      </div>

      <div class="rs-cari-bungkus">
        <input type="search" class="rs-cari" placeholder="Cari nama siswa, nama wali, nomor SPMB, atau WhatsApp…"
               wire:model.live.debounce.400ms="cari" autocomplete="off">
        <span class="rs-hint">
          @if ($cari !== '')
            {{ $daftar->count() }} hasil untuk “{{ $cari }}”
          @else
            Menampilkan {{ $daftar->count() }} pendaftar terbaru. Ketik untuk mencari seluruh data.
          @endif
        </span>
      </div>

      <div class="rs-daftar">
        @forelse ($daftar as $r)
          @php [$bg, $fg] = $warnaStatus[$r->status] ?? ['#eef4fb', '#1f3a5f']; @endphp
          <a href="{{ $RES::getUrl('view', ['record' => $r]) }}" class="rs-baris">
            <span class="rs-ava">{{ mb_strtoupper(mb_substr((string) $r->nama_siswa, 0, 1)) }}</span>
            <span class="rs-isi">
              <b>{{ $r->nama_siswa }}</b>
              <span>
                {{ $r->nomor }}
                @if ($r->minat_program) · {{ $r->minat_program }} @endif
                @if ($r->gelombang) · {{ $r->gelombang->nama }} @endif
                · {{ $r->created_at?->format('d M Y') }}
              </span>
            </span>
            <span class="rs-badge" style="background:{{ $bg }};color:{{ $fg }}">
              {{ $STATUS[$r->status] ?? $r->status }}
            </span>
          </a>
        @empty
          <p class="rs-kosong">
            @if ($cari !== '')
              Tidak ada peserta yang cocok dengan “{{ $cari }}”.
            @else
              Belum ada pendaftar yang masuk.
            @endif
          </p>
        @endforelse
      </div>
    </div>

    {{-- ======================= pintasan fitur SPMB ======================= --}}
    <div class="rs-kartu">
      <div class="rs-kepala">
        <h2>Fitur SPMB</h2>
        <a href="{{ \App\Filament\Resources\SpmbGelombangs\SpmbGelombangResource::getUrl() }}">Gelombang & jadwal →</a>
      </div>
      <div class="rs-pintasan">
        @foreach ($fitur as $item)
          <a href="{{ $item['tautan'] }}">
            <span class="rs-ikon">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                <path d="{{ $item['ikon'] }}"/>
              </svg>
            </span>
            <span style="min-width:0">
              <b>
                {{ $item['judul'] }}
                @if ($item['judul'] === 'Belum terverifikasi' && $status['baru'] > 0)
                  <span class="rs-angka">{{ $status['baru'] }}</span>
                @endif
              </b>
              <span>{{ $item['ket'] }}</span>
            </span>
          </a>
        @endforeach
      </div>
    </div>
  </div>
</div>
</x-filament-panels::page>
