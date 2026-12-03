@extends('layouts.publik')
@section('judul', 'Kartu Konfirmasi Reuni Alumni — SMA IT Arafah')
@section('isi')

<style>
  .rk{font-size:14px;color:#334155}
  .rk-kartu{max-width:620px;margin:0 auto;background:#fff;border:1px solid #e7eef6;border-radius:20px;overflow:hidden;
    box-shadow:0 18px 40px -30px rgba(31,58,95,.9)}
  .rk-kepala{position:relative;overflow:hidden;background:linear-gradient(125deg,#1b3455,#1f3a5f 55%,#2b5288);color:#fff;padding:22px 22px 20px}
  .rk-kepala:after{content:"";position:absolute;right:-60px;top:-70px;width:190px;height:190px;border-radius:50%;
    background:radial-gradient(circle,rgba(253,209,0,.18),transparent 70%)}
  .rk-eyebrow{font-size:10px;font-weight:800;letter-spacing:.18em;text-transform:uppercase;color:rgba(255,255,255,.65)}
  .rk-kepala h1{margin:7px 0 4px;font-size:21px;font-weight:800;line-height:1.25;position:relative;z-index:1}
  .rk-kepala p{margin:0;font-size:12.5px;color:#cfe0f3;position:relative;z-index:1}
  .rk-cek{display:inline-flex;align-items:center;gap:7px;background:rgba(53,208,127,.18);border:1px solid rgba(53,208,127,.45);
    color:#b9f3cf;border-radius:999px;padding:5px 12px;font-size:11.5px;font-weight:800;margin-bottom:10px;position:relative;z-index:1}
  .rk-isi{padding:20px 22px 22px}
  .rk-kode{background:#f2f6fb;border:1px dashed #b9cadc;border-radius:13px;padding:13px 16px;text-align:center;margin-bottom:16px}
  .rk-kode span{display:block;font-size:9.5px;font-weight:800;letter-spacing:.16em;text-transform:uppercase;color:#8aa0b8;margin-bottom:3px}
  .rk-kode b{font-family:"Courier New",monospace;font-size:23px;letter-spacing:.14em;color:#1f3a5f}
  .rk-baris{display:flex;justify-content:space-between;gap:14px;padding:9px 0;border-bottom:1px dashed #eef3f9;font-size:13px}
  .rk-baris:last-of-type{border-bottom:0}
  .rk-baris .l{color:#7c8ba1}
  .rk-baris .v{font-weight:700;color:#14273d;text-align:right}
  .rk-aksi{display:flex;flex-wrap:wrap;gap:9px;margin-top:16px}
  .rk-aksi a,.rk-aksi button{flex:1 1 170px;display:inline-flex;align-items:center;justify-content:center;gap:7px;
    height:44px;border-radius:11px;font-size:13px;font-weight:800;text-decoration:none;cursor:pointer;font-family:inherit;border:1px solid #dfe8f1;background:#fff;color:#1f3a5f}
  .rk-aksi .utama{background:#1f3a5f;border-color:#1f3a5f;color:#fff}
  .rk-aksi .hijau{background:#12805a;border-color:#12805a;color:#fff}
  .rk-catatan{font-size:11.5px;color:#94a3b8;line-height:1.55;margin-top:14px;text-align:center}
  @media print{
    header, footer, .rk-aksi, .rk-sembunyi{display:none !important}
    body{background:#fff}
    .rk-kartu{box-shadow:none;border:2px solid #1f3a5f}
    .rk-isi{padding:16px}
  }
</style>

<div class="wrap py-12 md:py-14">
  <div class="rk">
    <div class="rk-kartu">
      <div class="rk-kepala">
        <div class="rk-cek">✓ Kehadiran Anda tercatat</div>
        <div class="rk-eyebrow">Reuni Alumni SMA IT Arafah</div>
        <h1>Terima kasih, {{ $k->nama }}</h1>
        <p>Rabu, 9 Desember 2026 · Ba&#39;da Isya · Palangka Raya</p>
      </div>

      <div class="rk-isi">
        <div class="rk-kode">
          <span>Kode konfirmasi</span>
          <b>{{ $k->kode }}</b>
        </div>

        <div class="rk-baris"><span class="l">Nama</span><span class="v">{{ $k->nama }}</span></div>
        @if ($k->angkatan)
          <div class="rk-baris"><span class="l">Tahun lulus</span><span class="v">{{ $k->angkatan }}</span></div>
        @endif
        <div class="rk-baris"><span class="l">Jumlah orang</span><span class="v">{{ $k->jumlah_orang }} orang</span></div>
        <div class="rk-baris"><span class="l">WhatsApp</span><span class="v">{{ $k->whatsapp }}</span></div>
        <div class="rk-baris"><span class="l">Dikonfirmasi</span><span class="v">{{ $k->created_at?->locale('id')->translatedFormat('j F Y, H.i') }} WIB</span></div>

        <div class="rk-aksi">
          <button type="button" class="utama" onclick="window.print()">Cetak / Simpan PDF</button>
          <a class="hijau" href="{{ route('reuni.kalender', ['kode' => $k->kode]) }}">Simpan ke kalender</a>
          <a href="https://wa.me/{{ \App\Support\PesanWa::normalisasi($waAdmin) }}" target="_blank" rel="noopener">Chat panitia</a>
        </div>

        <p class="rk-catatan">
          Tunjukkan kode ini saat check-in. Lokasi acara menyusul dan akan diinformasikan lewat WhatsApp.
          Ingin mengubah data? Isi ulang formulir dengan nomor WhatsApp yang sama — konfirmasi Anda diperbarui.
        </p>

        <p class="rk-catatan rk-sembunyi">
          <a href="{{ route('reuni.index') }}" style="color:#1f3a5f;font-weight:700">← Kembali ke halaman undangan</a>
        </p>
      </div>
    </div>
  </div>
</div>
@endsection
