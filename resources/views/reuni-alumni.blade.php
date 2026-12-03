@extends('layouts.publik')
@section('judul', 'Konfirmasi Kehadiran Reuni Alumni & Mau\'izhah Hasanah — SMA IT Arafah')
@section('isi')

@include('partials.hero', [
  'kecil' => 'Undangan Reuni Alumni',
  'judul' => 'Reuni Alumni SMA IT Arafah — Palangka Raya',
  'sub' => 'Bersama Mau\'izhah Hasanah oleh Syekh Dr. Ahmad Hasan (Universitas Al-Azhar, Mesir). Konfirmasikan kehadiran Anda di halaman ini.',
])

<style>
  .ra{font-size:14px;color:#334155}
  .ra-grid{display:grid;grid-template-columns:minmax(0,1.15fr) minmax(0,.85fr);gap:22px;align-items:start}
  @media (max-width:900px){.ra-grid{grid-template-columns:1fr}}
  .ra-kartu{background:#fff;border:1px solid #e7eef6;border-radius:18px;overflow:hidden;box-shadow:0 10px 24px -20px rgba(31,58,95,.8)}
  .ra-kartu-kepala{background:#f2f6fb;border-bottom:1px solid #e2ecf6;padding:13px 18px;display:flex;align-items:center;gap:9px}
  .ra-kartu-kepala b{font-size:13.5px;color:#1f3a5f}
  .ra-kartu-isi{padding:16px 18px 18px}
  .ra-rinci{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:16px}
  @media (max-width:560px){.ra-rinci{grid-template-columns:1fr}}
  .ra-ubin{background:#fff;border:1px solid #e7eef6;border-radius:14px;padding:12px 14px}
  .ra-ubin .lbl{font-size:10px;font-weight:800;letter-spacing:.12em;text-transform:uppercase;color:#8aa0b8;display:block;margin-bottom:4px}
  .ra-ubin .isi{font-size:13px;font-weight:700;color:#1f3a5f;line-height:1.45}
  .ra-ubin .ket{font-size:11.5px;color:#7c8ba1;font-weight:500;line-height:1.5;margin-top:3px}
  .ra-acara{margin:0;padding:0;list-style:none;counter-reset:ra}
  .ra-acara li{position:relative;padding:8px 0 8px 34px;border-bottom:1px dashed #eaf1f8;font-size:13px}
  .ra-acara li:last-child{border-bottom:0}
  .ra-acara li:before{counter-increment:ra;content:counter(ra);position:absolute;left:0;top:7px;width:23px;height:23px;
    border-radius:50%;background:#1f3a5f;color:#fff;font-size:11px;font-weight:800;display:grid;place-items:center}
  .ra-form{position:sticky;top:84px}
  @media (max-width:900px){.ra-form{position:static}}
  .ra-label{display:block;font-size:12.5px;font-weight:700;color:#1f3a5f;margin:0 0 5px}
  .ra-input{display:block;width:100%;height:45px;border:1px solid #dfe8f1;border-radius:11px;background:#fff;
    padding:0 13px;font-size:16px;color:#1e293b;font-family:inherit}
  .ra-input:focus{outline:none;border-color:#1f3a5f;box-shadow:0 0 0 4px rgba(31,58,95,.10)}
  select.ra-input{font-size:14.5px}
  textarea.ra-input{height:auto;padding:11px 13px;font-size:14px;line-height:1.5}
  .ra-medan{margin-bottom:12px}
  .ra-note{font-size:11.5px;color:#7c8ba1;margin:3px 0 0;line-height:1.45}
  .ra-tombol{display:inline-flex;align-items:center;justify-content:center;gap:8px;width:100%;height:47px;
    background:#1f3a5f;color:#fff;border:0;border-radius:12px;font-size:14px;font-weight:800;font-family:inherit;cursor:pointer;margin-top:6px}
  .ra-tombol:hover{background:#24457a}
  .ra-hp{position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden}
  .ra-galat{background:#fef2f2;border:1px solid #fecaca;color:#b91c1c;border-radius:11px;padding:10px 12px;font-size:12.5px;margin-bottom:14px}
  .ra-galat ul{margin:5px 0 0;padding-left:18px}
  .ra-hitung{display:inline-flex;align-items:center;gap:7px;background:#fffbe8;border:1px solid #f2e3ac;color:#7a5c00;
    border-radius:999px;padding:5px 12px;font-size:12px;font-weight:700}
  .ra-info{font-size:12.5px;color:#64748b;line-height:1.6;margin-top:12px}
  .ra-info b{color:#1f3a5f}
</style>

<div class="wrap py-12 md:py-14">
  <div class="ra">

    <div class="flex flex-wrap items-center gap-3 mb-5">
      <span class="chip">Rabu, 9 Desember 2026</span>
      <span class="chip">Ba&#39;da Isya s.d. selesai</span>
      <span class="chip">Palangka Raya</span>
      @if ($jumlahKonfirmasi > 0)
        <span class="ra-hitung">✓ {{ $jumlahKonfirmasi }} alumni sudah konfirmasi</span>
      @endif
    </div>

    <div class="ra-grid">
      <div>
        <div class="ra-rinci">
          <div class="ra-ubin">
            <span class="lbl">Hari &amp; waktu</span>
            <div class="isi">Rabu, 9 Desember 2026</div>
            <div class="ket">Ba&#39;da Isya sampai selesai</div>
          </div>
          <div class="ra-ubin">
            <span class="lbl">Tempat</span>
            <div class="isi">Palangka Raya</div>
            <div class="ket">Lokasi menyusul, sesuai kesepakatan alumni — diinformasikan lewat WhatsApp.</div>
          </div>
          <div class="ra-ubin">
            <span class="lbl">Pemateri</span>
            <div class="isi">Syekh Dr. Ahmad Hasan</div>
            <div class="ket">Universitas Al-Azhar, Mesir</div>
          </div>
          <div class="ra-ubin">
            <span class="lbl">Penerjemah</span>
            <div class="isi">Ustadz M. Daniel Syatta</div>
            <div class="ket">Mau&#39;izhah Hasanah &amp; tanya jawab</div>
          </div>
        </div>

        <div class="ra-kartu">
          <div class="ra-kartu-kepala">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="#1f3a5f" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/></svg>
            <b>Susunan acara</b>
          </div>
          <div class="ra-kartu-isi">
            <ol class="ra-acara">
              <li>Pembukaan</li>
              <li>Sambutan-sambutan</li>
              <li>Mau&#39;izhah Hasanah bersama Syekh Dr. Ahmad Hasan</li>
              <li>Tanya jawab</li>
              <li>Ramah tamah dan sesi silaturahim alumni</li>
              <li>Doa dan penutup</li>
            </ol>
            <p class="ra-info">
              Acara ini untuk <b>Alumni SMA IT Arafah di Palangka Raya dan sekitarnya</b>. Boleh mengajak keluarga —
              tulis jumlah orang yang akan hadir di formulir konfirmasi supaya panitia menyiapkan konsumsi.
            </p>
          </div>
        </div>
      </div>

      <div class="ra-form">
        <div class="ra-kartu">
          <div class="ra-kartu-kepala">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="#1f3a5f" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 12l2 2 4-4"/><circle cx="12" cy="12" r="9"/></svg>
            <b>Konfirmasi kehadiran</b>
          </div>
          <div class="ra-kartu-isi">
            @if ($errors->any())
              <div class="ra-galat">
                <b>Ada yang perlu diperbaiki:</b>
                <ul>
                  @foreach ($errors->all() as $galat)
                    <li>{{ $galat }}</li>
                  @endforeach
                </ul>
              </div>
            @endif

            <form method="POST" action="{{ route('reuni.simpan') }}">
              @csrf
              <div class="ra-hp" aria-hidden="true">
                <label>Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label>
              </div>

              <div class="ra-medan">
                <label class="ra-label" for="ra-nama">Nama lengkap <span style="color:#e11d48">*</span></label>
                <input id="ra-nama" class="ra-input" name="nama" value="{{ old('nama') }}" required maxlength="120"
                       placeholder="Nama Anda saat di SMA IT Arafah" autocomplete="name">
              </div>

              <div class="ra-medan">
                <label class="ra-label" for="ra-wa">Nomor WhatsApp <span style="color:#e11d48">*</span></label>
                <input id="ra-wa" class="ra-input" name="whatsapp" value="{{ old('whatsapp') }}" required
                       inputmode="tel" maxlength="25" placeholder="08xxxxxxxxxx" autocomplete="tel">
                <p class="ra-note">Dipakai panitia untuk mengirim info lokasi &amp; pengingat acara.</p>
              </div>

              <div class="ra-medan">
                <label class="ra-label" for="ra-angkatan">Tahun lulus <span style="color:#94a3b8;font-weight:600">(boleh dikosongkan)</span></label>
                <select id="ra-angkatan" class="ra-input" name="angkatan">
                  <option value="">— pilih tahun —</option>
                  @foreach ($angkatan as $tahun)
                    <option value="{{ $tahun }}" @selected(old('angkatan') === $tahun)>{{ $tahun }}</option>
                  @endforeach
                </select>
              </div>

              <div class="ra-medan">
                <label class="ra-label" for="ra-jumlah">Jumlah orang yang hadir</label>
                <select id="ra-jumlah" class="ra-input" name="jumlah_orang">
                  @for ($n = 1; $n <= 10; $n++)
                    <option value="{{ $n }}" @selected((string) old('jumlah_orang', 1) === (string) $n)>{{ $n }} orang{{ $n === 1 ? ' (saya sendiri)' : '' }}</option>
                  @endfor
                </select>
              </div>

              <div class="ra-medan">
                <label class="ra-label" for="ra-catatan">Catatan <span style="color:#94a3b8;font-weight:600">(opsional)</span></label>
                <textarea id="ra-catatan" class="ra-input" name="catatan" rows="2" maxlength="500"
                          placeholder="Mis. ikut keluarga, butuh info lokasi, atau titip pesan">{{ old('catatan') }}</textarea>
              </div>

              <button type="submit" class="ra-tombol">Saya akan hadir</button>
              <p class="ra-note" style="text-align:center;margin-top:9px">
                Data hanya dipakai panitia reuni. Setelah mengirim, Anda mendapat kartu konfirmasi.
              </p>
            </form>
          </div>
        </div>

        <p class="ra-info" style="padding:0 4px">
          Ada pertanyaan? Hubungi panitia lewat
          <a href="https://wa.me/{{ \App\Support\PesanWa::normalisasi($waAdmin) }}" target="_blank" rel="noopener" style="color:#1f3a5f;font-weight:700">WhatsApp panitia</a>.
        </p>
      </div>
    </div>

  </div>
</div>
@endsection
