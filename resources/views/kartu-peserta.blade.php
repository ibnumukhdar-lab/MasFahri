<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Kartu Peserta Tes SPMB — SMA IT Arafah</title>
<meta name="robots" content="noindex,nofollow">
<style>
  :root{
    --navy:#1f3a5f; --navy-2:#24457a; --emas:#fdd100;
    --garis:#dbe7f4; --teks:#334155; --redup:#64748b; --soft:#f4f8fc;
  }
  *{box-sizing:border-box}
  body{margin:0;background:#eef2f7;color:var(--teks);
    font-family:"Segoe UI",Roboto,Helvetica,Arial,sans-serif;-webkit-print-color-adjust:exact;print-color-adjust:exact}

  /* ---- bilah aksi (tidak ikut tercetak) ---- */
  .bar{position:sticky;top:0;z-index:5;display:flex;flex-wrap:wrap;gap:10px;align-items:center;
    background:#fff;border-bottom:1px solid #dbe3ec;padding:11px 18px}
  .bar b{font-size:14px;color:var(--navy)}
  .bar .ket{font-size:12px;color:var(--redup);margin-right:auto}
  .bar .ket span{display:block;font-size:11px;color:#94a3b8}
  .tombol{display:inline-flex;align-items:center;gap:7px;border:0;cursor:pointer;text-decoration:none;
    border-radius:10px;padding:10px 16px;font-size:13px;font-weight:700;font-family:inherit;line-height:1}
  .tombol.cetak{background:var(--navy);color:#fff}
  .tombol.cetak:hover{background:var(--navy-2)}
  .tombol.tutup{background:#eef2f7;color:#475569}
  .tombol svg{width:16px;height:16px;flex:none}

  /* ---- kartu ---- */
  .lembar{display:flex;flex-direction:column;align-items:center;gap:16px;padding:22px 14px 40px}
  .kartu{width:100%;max-width:780px;background:#fff;border:2px solid var(--navy);border-radius:14px;
    overflow:hidden;box-shadow:0 10px 26px rgba(15,23,42,.10)}
  .kepala{display:flex;align-items:center;gap:12px;background:var(--navy);color:#fff;padding:12px 16px}
  .kepala img{width:44px;height:44px;object-fit:contain;background:#fff;border-radius:9px;padding:3px;flex:none}
  .kepala .ident{min-width:0;flex:1}
  .kepala .sekolah{font-size:13px;font-weight:800;letter-spacing:.03em;line-height:1.2}
  .kepala .jenis{font-size:11px;color:#cfe0f3;margin-top:2px}
  .kepala .tahun{font-size:11px;font-weight:700;background:rgba(255,255,255,.13);
    border:1px solid rgba(255,255,255,.24);border-radius:999px;padding:4px 10px;white-space:nowrap}

  .isi{padding:13px 16px 12px}
  .identitas{display:flex;gap:14px;align-items:flex-start}
  .identitas-teks{flex:1;min-width:0}
  .foto{width:88px;height:114px;flex:none;border:1px solid var(--garis);border-radius:8px;
    background:#fff;padding:2px}
  .foto img{width:100%;height:100%;object-fit:cover;display:block;border-radius:6px}
  .foto-kosong{width:100%;height:100%;border:1px dashed #c6d8ea;border-radius:6px;
    display:flex;flex-direction:column;align-items:center;justify-content:center;gap:2px;
    color:#a9bccf;font-size:9.5px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;text-align:center}
  .nama-baris{display:flex;flex-wrap:wrap;align-items:baseline;gap:4px 14px;
    border-bottom:1px solid var(--garis);padding-bottom:8px;margin-bottom:9px}
  .nama{font-size:19px;font-weight:800;color:var(--navy);line-height:1.15}
  .nomor{font-family:"Courier New",monospace;font-size:13px;font-weight:700;color:#0f172a;
    letter-spacing:.06em;background:var(--soft);border:1px solid var(--garis);border-radius:6px;padding:2px 8px}
  .grid{display:grid;grid-template-columns:1fr 1fr;gap:0 18px}
  .baris{display:flex;gap:8px;font-size:12px;padding:3px 0;border-bottom:1px dotted #e6edf5}
  .baris .k{width:88px;flex:none;color:var(--redup)}
  .baris .v{font-weight:600;color:#1e293b;min-width:0}
  .blok{margin-top:9px}
  .blok .judul{font-size:9.5px;font-weight:800;letter-spacing:.13em;text-transform:uppercase;
    color:#8aa0b8;margin-bottom:3px}
  .tahap{margin:0;padding:0;list-style:none;font-size:12px}
  .tahap li{display:flex;align-items:center;gap:10px;padding:2px 0}
  .tahap-teks{flex:1;min-width:0}
  .tahap b{color:var(--navy)}
  .judul-paraf{display:flex;justify-content:space-between;align-items:baseline;gap:10px}
  .judul-paraf span{font-size:8px;font-weight:800;letter-spacing:.13em;color:#b9cadc}
  .paraf{width:120px;height:32px;flex:none;border:1px dashed #b9cadc;border-radius:6px;background:#fcfdff}
  .redup-kecil{font-size:12px;color:var(--redup)}

  .kode{margin-top:11px;background:var(--navy);border-radius:11px;padding:9px 14px;text-align:center;color:#fff}
  .kode .label{font-size:9.5px;font-weight:800;letter-spacing:.18em;text-transform:uppercase;color:#cfe0f3}
  .kode .angka{font-family:"Courier New",monospace;font-size:27px;font-weight:700;letter-spacing:.32em;
    line-height:1.25;text-indent:.32em}
  .kode .ket{font-size:10px;color:#cfe0f3;margin-top:2px}

  .login{margin-top:9px;border:1px dashed #b9cadc;border-radius:9px;background:#fbfdff;padding:8px 12px}
  .login-judul{font-size:9px;font-weight:800;letter-spacing:.13em;text-transform:uppercase;color:#8aa0b8;margin-bottom:4px}
  .login-grid{display:grid;grid-template-columns:auto 1fr;gap:1px 10px;font-size:11.5px}
  .login-grid dt{color:var(--redup);font-weight:600;white-space:nowrap}
  .login-grid dd{margin:0;color:#1e293b;font-weight:700}
  .login-grid dd.mono{font-family:"Courier New",monospace;letter-spacing:.05em}
  .login-ket{margin:4px 0 0;font-size:9.5px;color:#8aa0b8;line-height:1.4}
  .catatan{display:flex;gap:14px;flex-wrap:wrap;font-size:10.5px;color:#475569;
    border-top:1px solid var(--garis);margin-top:10px;padding-top:7px}
  .catatan .kiri{flex:1;min-width:190px}
  .catatan .kanan{color:#94a3b8;text-align:right;white-space:nowrap}
  .peserta{display:flex;flex-direction:column}
  .gunting{display:flex;align-items:center;gap:10px;color:#8aa0b8;font-size:8.5px;font-weight:800;
    letter-spacing:.16em;text-transform:uppercase;margin:11px 0}
  .gunting::before,.gunting::after{content:"";flex:1;border-top:1px dashed #b9cadc}
  .gunting span{white-space:nowrap}
  .kepala-kanan{display:flex;flex-direction:column;align-items:flex-end;gap:4px;flex:none}
  .peran{font-size:8.5px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;
    background:var(--emas);color:#3d3300;border-radius:999px;padding:3px 9px;white-space:nowrap}
  .wali-isi{display:flex;gap:16px;align-items:center;padding:11px 16px 12px}
  .wali-isi .grid{flex:1;grid-template-columns:1fr 1fr;gap:0 16px}
  .wali-paraf{display:flex;flex-direction:column;align-items:center;gap:4px;flex:none}
  .wali-paraf .label{font-size:8px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:#9db2c9;text-align:center}
  .paraf-wali{width:132px;height:48px;background:#fff}
  .kaki{background:var(--soft);border-top:1px solid var(--garis);padding:6px 16px;
    font-size:10px;color:var(--redup);display:flex;justify-content:space-between;gap:10px}

  /* ---- cetak ---- */
  @page{size:A4;margin:10mm}
  @media print{
    body{background:#fff}
    .bar{display:none !important}
    .lembar{display:block;padding:0}
    .kartu{width:100%;max-width:none;margin:0;border-radius:0;box-shadow:none}
    .peserta{break-inside:avoid;page-break-inside:avoid;margin-bottom:7mm}
    .peserta:last-child{margin-bottom:0}
  }
  @media (max-width:640px){
    .grid{grid-template-columns:1fr}
    .nama{font-size:17px}
    .kepala .tahun{display:none}
    .bar .ket{display:none}
  }
</style>
</head>
<body>

<div class="bar">
  <b>Kartu peserta tes SPMB</b>
  <div class="ket">
    {{ $daftar->count() }} peserta · {{ $daftar->count() * 2 }} kartu · satu lembar A4 per peserta
    <span>Tekan Cetak, lalu pilih "Save as PDF" bila ingin menyimpan berkasnya.</span>
  </div>
  <button type="button" class="tombol cetak" onclick="window.print()">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9V2h12v7"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
    Cetak
  </button>
  <a class="tombol tutup" href="{{ url('/kelola/pendaftaran-spmb') }}">Kembali ke panel</a>
</div>

<div class="lembar">
@foreach ($daftar as $registrasi)
  @php $kartu = \App\Support\KartuTes::untuk($registrasi); @endphp
  <div class="peserta">

    {{-- ============ KARTU SISWA — dibawa siswa ============ --}}
    <section class="kartu kartu-siswa">
      <div class="kepala">
        <img src="/media/logo/logo-96.png" alt="Logo SMA IT Arafah">
        <div class="ident">
          <div class="sekolah">SMA IT ARAFAH BOARDING SCHOOL</div>
          <div class="jenis">Kartu Peserta Tes Penerimaan Murid Baru</div>
        </div>
        <div class="kepala-kanan">
          <div class="tahun">T.A. {{ $registrasi->tahun_ajaran }}</div>
          <div class="peran">Dibawa siswa</div>
        </div>
      </div>

      <div class="isi">
        <div class="identitas">
          <div class="identitas-teks">
            <div class="nama-baris">
              <div class="nama">{{ $registrasi->nama_siswa }}</div>
              <div class="nomor">{{ $registrasi->nomor }}</div>
            </div>

            <div class="grid">
              <div class="baris"><div class="k">Nama wali</div><div class="v">{{ $registrasi->nama_wali ?: '-' }}</div></div>
              <div class="baris"><div class="k">Jalur</div><div class="v">{{ $registrasi->minat_program ?: 'Reguler' }}</div></div>
              @php
                // Cukup tanggal hari tes — rincian tahapan tidak perlu diulang di sini.
                $hariList = $kartu['jadwalHari']
                    ->map(fn ($tahapan) => $tahapan->first()?->tanggal)
                    ->filter();
                $labelHari = $hariList->isNotEmpty()
                    ? $hariList->map(fn ($t) => $t->locale('id')->translatedFormat('l, j F Y'))->join(' · ')
                    : ($kartu['tanggalTes']
                        ? $kartu['tanggalTes']->locale('id')->translatedFormat('l, j F Y')
                        : 'Sesuai informasi panitia');
              @endphp
              <div class="baris"><div class="k">Gelombang</div><div class="v">{{ $kartu['gelombang']?->nama ?? '-' }}</div></div>
              <div class="baris"><div class="k">Hari tes</div><div class="v">{{ $labelHari }}</div></div>
            </div>
          </div>

          <div class="foto">
            @if ($kartu['foto'])
              <img src="{{ $kartu['foto'] }}" alt="Pas foto {{ $registrasi->nama_siswa }}">
            @else
              <div class="foto-kosong"><span>Foto</span><span>3 × 4</span></div>
            @endif
          </div>
        </div>

        <div class="blok">
          <div class="judul judul-paraf">Tahap tes <span>Paraf panitia</span></div>
          <ol class="tahap">
            <li><span class="tahap-teks"><b>1.</b> Tes Potensi Akademik <span class="redup-kecil">(CBT, daring)</span></span><span class="paraf"></span></li>
            <li><span class="tahap-teks"><b>2.</b> Baca Tulis Al-Qur'an <span class="redup-kecil">(praktik)</span></span><span class="paraf"></span></li>
            <li><span class="tahap-teks"><b>3.</b> Wawancara minat dan bakat</span><span class="paraf"></span></li>
          </ol>
        </div>

        <div class="kode">
          <div class="label">Kode login tes CBT</div>
          <div class="angka">{{ $kartu['kode'] }}</div>
          <div class="ket">Masuk di smaitarafah.sch.id/spmb/masuk, lalu buka menu Tes CBT dan masukkan kode ini.</div>
        </div>

        <div class="login">
          <div class="login-judul">Login halaman SPMB (Area Pendaftar)</div>
          <dl class="login-grid">
            <dt>Alamat</dt><dd>smaitarafah.sch.id/spmb/masuk</dd>
            <dt>Kode akun</dt><dd class="mono">{{ $registrasi->nomor }}</dd>
            <dt>Kata sandi</dt><dd>{{ $kartu['wa'] ?: '-' }}</dd>
          </dl>
          <p class="login-ket">
            Kata sandi = nomor WhatsApp yang didaftarkan. Kode 6 karakter di atas hanya untuk tes CBT,
            bukan untuk masuk halaman profil.
          </p>
        </div>

        <div class="catatan">
          <div class="kiri">
            Bawa kartu ini saat hadir tes dan tunjukkan kepada panitia.
            Kotak paraf diisi panitia setelah setiap tahap selesai. Tes CBT hanya bisa dikerjakan satu kali.
          </div>
          <div class="kanan">
            Sampit, {{ now()->locale('id')->translatedFormat('j F Y') }}<br>
            Panitia SPMB
          </div>
        </div>
      </div>

      <div class="kaki">
        <span>Dicetak panitia{{ $cetakOleh ? ': '.$cetakOleh : '' }}</span>
        <span>{{ $registrasi->nomor }} · {{ $registrasi->nama_siswa }}</span>
      </div>
    </section>

    {{-- ============ Garis potong ============ --}}
    <div class="gunting"><span>✂ Potong di sini</span></div>

    {{-- ============ KARTU WALI — dibawa wali ============ --}}
    <section class="kartu kartu-wali">
      <div class="kepala">
        <img src="/media/logo/logo-96.png" alt="Logo SMA IT Arafah">
        <div class="ident">
          <div class="sekolah">SMA IT ARAFAH BOARDING SCHOOL</div>
          <div class="jenis">Kartu Wali · Wawancara Orang Tua</div>
        </div>
        <div class="kepala-kanan">
          <div class="tahun">T.A. {{ $registrasi->tahun_ajaran }}</div>
          <div class="peran">Dibawa wali</div>
        </div>
      </div>

      <div class="wali-isi">
        <div class="grid">
          <div class="baris"><div class="k">Nama ayah</div><div class="v">{{ $kartu['ayah'] ?: '-' }}</div></div>
          <div class="baris"><div class="k">Nama ibu</div><div class="v">{{ $kartu['ibu'] ?: '-' }}</div></div>
          <div class="baris"><div class="k">Nama wali</div><div class="v">{{ $kartu['wali'] ?: '-' }}</div></div>
          <div class="baris"><div class="k">Nama anak</div><div class="v">{{ $registrasi->nama_siswa }}</div></div>
          <div class="baris"><div class="k">Kota asal</div><div class="v">{{ $kartu['kota'] ?: '-' }}</div></div>
          <div class="baris"><div class="k">Nomor</div><div class="v">{{ $registrasi->nomor }}</div></div>
        </div>

        <div class="wali-paraf">
          <span class="label">Paraf panitia<br>wawancara</span>
          <span class="paraf paraf-wali"></span>
        </div>
      </div>
    </section>

  </div>
@endforeach
</div>

</body>
</html>
