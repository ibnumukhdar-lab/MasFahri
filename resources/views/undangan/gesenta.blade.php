<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Undangan {{ $acara['judul'] }} 2026 · {{ $tamu->nama_tamu }}</title>
<meta name="description" content="Undangan pribadi {{ $tamu->nama_tamu }} untuk GESENTA 2026 — Gelar Seni dan Prestasi SMA IT Arafah, {{ $acara['hari'] }}.">
<meta name="robots" content="noindex, nofollow">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cinzel+Decorative:wght@700;900&family=Cormorant+Garamond:ital,wght@0,500;0,600;1,500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
    body { margin: 0; background: #0B3A22; -webkit-font-smoothing: antialiased; }
    a { color: #E9CF7E; }
    html { scroll-behavior: smooth; }
    .gst { min-height: 100vh; background: #0B3A22; color: #F6EFD9; font-family: 'Plus Jakarta Sans', system-ui, sans-serif; overflow-x: hidden; }
    .gst section, .gst header { box-sizing: border-box; }
    .gst h1, .gst h2, .gst p { margin-top: 0; }
    .gst .kartu { background: #FBF6E9; color: #0B3A22; border: 2px solid #D4B45A; border-radius: 20px; }
    .gst .pil { display: inline-block; padding: 12px 28px; border: 1.5px solid #D4B45A; border-radius: 999px; background: rgba(0,0,0,.25); font-weight: 700; letter-spacing: .08em; font-size: 15px; }
    .gst .tombol { display: inline-block; padding: 14px 32px; border-radius: 999px; background: #D4B45A; color: #0B3A22; font-weight: 700; text-decoration: none; font-size: 15px; }
    .gst .kisi { display: grid; grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); gap: 16px; }
    .gst .lambang { width: 72px; height: 72px; margin: 0 auto -36px; position: relative; z-index: 1; border-radius: 50%; background: #0B3A22; border: 3px solid #D4B45A; display: flex; align-items: center; justify-content: center; font-family: 'Cinzel Decorative', serif; font-size: 36px; font-weight: 900; color: #F6EFD9; }
    @media (max-width: 640px) {
        .gst .sembunyi-hp { display: none; }
        .gst .pil { font-size: 13px; padding: 10px 20px; }
    }
</style>
</head>
<body>
<div class="gst">

    {{-- ================= HERO ================= --}}
    <header style="position: relative; padding: 72px 20px 96px; text-align: center; background: radial-gradient(ellipse 60% 70% at 50% 0%, #1C6B3E 0%, #0F4A2B 55%, #0B3A22 100%); border-bottom: 1px solid rgba(212,180,90,.35);">
        <svg class="sembunyi-hp" aria-hidden="true" width="110" height="165" viewBox="0 0 100 150" style="position:absolute; left:16px; bottom:18px; opacity:.5"><path d="M50 4 C78 40 96 88 96 146 L4 146 C4 88 22 40 50 4 Z" fill="none" stroke="#D4B45A" stroke-width="1.5"/><path d="M50 20 L50 140 M50 60 L30 80 M50 60 L70 80 M50 90 L24 116 M50 90 L76 116" fill="none" stroke="#D4B45A" stroke-width="1"/><circle cx="50" cy="44" r="3" fill="#E9CF7E"/></svg>
        <svg class="sembunyi-hp" aria-hidden="true" width="110" height="165" viewBox="0 0 100 150" style="position:absolute; right:16px; bottom:18px; opacity:.5"><path d="M50 4 C78 40 96 88 96 146 L4 146 C4 88 22 40 50 4 Z" fill="none" stroke="#D4B45A" stroke-width="1.5"/><path d="M50 20 L50 140 M50 60 L30 80 M50 60 L70 80 M50 90 L24 116 M50 90 L76 116" fill="none" stroke="#D4B45A" stroke-width="1"/><circle cx="50" cy="44" r="3" fill="#E9CF7E"/></svg>

        <p style="margin: 0 0 24px; font-size: 12px; font-weight: 700; letter-spacing: .22em; color: #E9CF7E">{{ strtoupper($acara['penyelenggara']) }} MEMPERSEMBAHKAN</p>

        <div class="lambang">7</div>

        <div style="max-width: 620px; margin: 0 auto; padding: 52px 26px 36px; background: #FBF6E9; border: 2px solid #D4B45A; border-radius: 24px; box-shadow: 0 0 0 6px rgba(212,180,90,.18), 0 24px 60px rgba(0,0,0,.35); color: #0B3A22;">
            <h1 style="margin: 0; font-family: 'Cinzel Decorative', serif; font-weight: 900; font-size: clamp(38px, 9vw, 84px); line-height: 1; letter-spacing: .01em">{{ $acara['judul'] }}</h1>
            <p style="margin: 14px 0 0; font-size: 13px; font-weight: 700; letter-spacing: .18em">{{ $acara['subjudul'] }}</p>
            <div aria-hidden="true" style="width: 120px; height: 1px; background: #D4B45A; margin: 22px auto"></div>
            <p style="margin: 0; font-family: 'Cormorant Garamond', serif; font-style: italic; font-size: clamp(19px, 4.6vw, 24px); color: #6B5419">{{ $acara['tagline'] }}</p>
        </div>

        <p class="pil" style="margin: 32px 0 0">{{ strtoupper($acara['hari']) }}</p>
        <div style="margin-top: 28px"><a class="tombol" href="#detail">Lihat Detail Acara</a></div>
    </header>

    {{-- ================= SALAM & NAMA TAMU ================= --}}
    <section style="padding: 72px 20px; text-align: center;">
        <div style="max-width: 680px; margin: 0 auto;">
            <p style="margin: 0; font-family: 'Cormorant Garamond', serif; font-style: italic; font-size: clamp(22px, 5.4vw, 30px); color: #E9CF7E">Assalamu'alaikum Warahmatullahi Wabarakatuh</p>
            <div aria-hidden="true" style="width: 10px; height: 10px; margin: 20px auto 32px; background: #D4B45A; transform: rotate(45deg)"></div>

            <div class="kartu" style="padding: 26px 24px;">
                <p style="margin: 0; font-size: 11.5px; font-weight: 700; letter-spacing: .2em; color: #8A6D1F">KEPADA YTH.</p>
                @if($tamu->butuhDataPengisi())
                    <p style="margin: 10px 0 0; font-family: 'Cormorant Garamond', serif; font-weight: 600; font-size: clamp(23px, 5.6vw, 30px); line-height: 1.25">{{ $tamu->nama_tamu }}</p>
                    @if($tamu->keterangan)
                        <p style="margin: 8px 0 0; font-size: 13.5px; color: #4E5F55">{{ $tamu->keterangan }}</p>
                    @endif
                @else
                    <p style="margin: 10px 0 0; font-family: 'Cormorant Garamond', serif; font-weight: 600; font-size: clamp(24px, 6vw, 32px); line-height: 1.2">{{ $tamu->nama_tamu }}</p>
                    @if($tamu->keterangan)
                        <p style="margin: 8px 0 0; font-size: 13.5px; color: #4E5F55">{{ $tamu->keterangan }}</p>
                    @endif
                @endif
                <p style="margin: 10px 0 0; font-size: 13px; color: #8A6D1F">di Tempat</p>
            </div>

            <p style="margin: 34px 0 0; font-size: 16px; line-height: 1.8; color: #E8E1C8">
                Dengan memanjatkan puji syukur ke hadirat Allah SWT, kami mengundang dengan hormat
                Bapak/Ibu untuk hadir dalam malam puncak apresiasi kreativitas budaya dan prestasi
                putra-putri kita pada perhelatan akbar
                <strong style="color: #E9CF7E">{{ $acara['judul'] }} 2026</strong>.
            </p>
        </div>
    </section>

    {{-- ================= WAKTU & TEMPAT ================= --}}
    <section id="detail" style="padding: 72px 20px; background: #0F4A2B; border-top: 1px solid rgba(212,180,90,.25); border-bottom: 1px solid rgba(212,180,90,.25);">
        <div style="max-width: 1080px; margin: 0 auto; text-align: center;">
            <p style="margin: 0; font-size: 12px; font-weight: 700; letter-spacing: .22em; color: #E9CF7E">DETAIL PELAKSANAAN ACARA</p>
            <h2 style="margin: 10px 0 36px; font-family: 'Cormorant Garamond', serif; font-weight: 600; font-size: clamp(30px, 7vw, 44px); color: #FBF6E9">Waktu &amp; Tempat</h2>

            <div class="kisi">
                @foreach ([
                    ['HARI & TANGGAL', $acara['hari'], 'Malam Puncak Gelar Seni & Prestasi'],
                    ['WAKTU PELAKSANAAN', $acara['waktu'], 'Dimohon hadir tepat waktu'],
                    ['LOKASI ACARA', $acara['lokasi'], $acara['lokasi_ket']],
                    ['DRESSCODE TAMU', $acara['dresscode'], $acara['dressket']],
                ] as [$label, $isi, $ket])
                    <div class="kartu" style="padding: 26px 18px; border-radius: 18px;">
                        <p style="margin: 0; font-size: 11.5px; font-weight: 700; letter-spacing: .16em; color: #8A6D1F">{{ $label }}</p>
                        <p style="margin: 12px 0 6px; font-size: 19px; font-weight: 700; line-height: 1.3">{{ $isi }}</p>
                        <p style="margin: 0; font-size: 13px; color: #4E5F55">{{ $ket }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ================= PENAMPILAN ================= --}}
    <section style="padding: 72px 20px; text-align: center;">
        <div style="max-width: 960px; margin: 0 auto;">
            <p style="margin: 0; font-size: 12px; font-weight: 700; letter-spacing: .22em; color: #E9CF7E">MAHAKARYA SISWA/I {{ strtoupper($acara['penyelenggara']) }}</p>
            <h2 style="margin: 10px 0 36px; font-family: 'Cormorant Garamond', serif; font-weight: 600; font-size: clamp(26px, 6.4vw, 44px); color: #FBF6E9">12 Penampilan Seni &amp; Budaya</h2>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 14px; text-align: left;">
                @foreach ($acara['penampilan'] as $i => $nama)
                    @php $penutup = $i === count($acara['penampilan']) - 1; @endphp
                    <div style="display: flex; align-items: center; gap: 14px; padding: 15px 16px; border-radius: 14px; border: 2px solid #D4B45A; color: #0B3A22; background: {{ $penutup ? '#E9CF7E' : '#FBF6E9' }}; {{ $penutup ? 'box-shadow: 0 0 0 4px rgba(233,207,126,.25);' : '' }}">
                        <span style="flex: none; width: 34px; height: 34px; border-radius: 50%; border: 1.5px solid #B8962F; display: flex; align-items: center; justify-content: center; font-family: 'Cormorant Garamond', serif; font-weight: 600; font-size: 17px">{{ $i + 1 }}</span>
                        <span style="font-weight: 700; font-size: 15px; line-height: 1.3">{{ $nama }}</span>
                    </div>
                @endforeach
            </div>

            <p style="margin: 22px 0 0; font-size: 13.5px; color: #CFC6A8">Penampilan nomor 12 menjadi penutup spesial malam puncak.</p>
        </div>
    </section>

    {{-- ================= KONFIRMASI KEHADIRAN ================= --}}
    <section id="konfirmasi" style="padding: 72px 20px; background: #0F4A2B; border-top: 1px solid rgba(212,180,90,.25); border-bottom: 1px solid rgba(212,180,90,.25);">
        <div style="max-width: 560px; margin: 0 auto;">
            <p style="margin: 0 0 6px; font-size: 12px; font-weight: 700; letter-spacing: .22em; color: #E9CF7E; text-align: center">KONFIRMASI KEHADIRAN</p>
            <h2 style="margin: 0 0 20px; font-family: 'Cormorant Garamond', serif; font-weight: 600; font-size: clamp(26px, 6.4vw, 38px); color: #FBF6E9; text-align: center">Bapak/Ibu berkenan hadir?</h2>

            @if($sukses)
                <div style="margin: 0 0 18px; padding: 14px 16px; border-radius: 12px; background: #E9F7EC; border: 1.5px solid #7CC48A; color: #14532D; font-size: 13.5px; font-weight: 600">{{ $sukses }}</div>
            @endif

            @if($tamu->butuhDataPengisi())
                <p style="margin: 0 0 16px; text-align: center; font-size: 13px; color: #CFC6A8">
                    <strong style="color: #E9CF7E">{{ $hadir }} orang</strong> sudah mengonfirmasi hadir
                    @if($orang > 0) · total {{ $orang }} orang @endif
                </p>
            @endif

            @if($tamu->sudahKonfirmasi())
                <p style="margin: 0 0 16px; text-align: center; font-size: 13px; color: #CFC6A8">
                    Konfirmasi tersimpan:
                    <strong style="color: #E9CF7E">{{ $tamu->status_label }}</strong>
                    @if($tamu->status_hadir === 'hadir' && $tamu->jumlah_hadir)
                        · {{ $tamu->jumlah_hadir }} orang
                    @endif
                </p>
            @endif

            <form method="POST" action="{{ url('/undangan/gesenta:' . $tamu->slug) }}" style="background: #FBF6E9; color: #0B3A22; border: 2px solid #D4B45A; border-radius: 18px; padding: 22px 20px;">
                @csrf

                @if($tamu->butuhDataPengisi())
                    <div style="margin-bottom: 14px;">
                        <label style="display: block;">
                            <span style="display: block; margin-bottom: 6px; font-size: 11px; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; color: #8A6D1F">Nama lengkap <span style="color:#9F1239">*</span></span>
                            <input type="text" name="nama" required maxlength="120" value="{{ old('nama') }}" placeholder="Contoh: Rina Wulandari, S.Pd." style="width: 100%; box-sizing: border-box; padding: 12px 14px; border: 1.5px solid #C9BE9B; border-radius: 12px; font-size: 15px; font-family: inherit;">
                        </label>
                        @error('nama')<p style="margin: 6px 0 0; color: #9F1239; font-size: 12.5px; font-weight: 600">{{ $message }}</p>@enderror
                    </div>

                    <div style="margin-bottom: 16px;">
                        <label style="display: block;">
                            <span style="display: block; margin-bottom: 6px; font-size: 11px; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; color: #8A6D1F">Unit <span style="color:#9F1239">*</span></span>
                            <select name="unit" required style="width: 100%; box-sizing: border-box; padding: 12px 14px; border: 1.5px solid #C9BE9B; border-radius: 12px; font-size: 15px; font-family: inherit; background: #fff; color: #0B3A22;">
                                <option value="">— pilih unit —</option>
                                @foreach($unit as $kunci => $label)
                                    <option value="{{ $kunci }}" @selected(old('unit') === $kunci)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>
                        @error('unit')<p style="margin: 6px 0 0; color: #9F1239; font-size: 12.5px; font-weight: 600">{{ $message }}</p>@enderror
                    </div>
                @endif

                <div style="display: grid; gap: 10px; grid-template-columns: 1fr 1fr;">
                    <label style="display: flex; align-items: center; gap: 10px; padding: 12px 14px; border: 1.5px solid #C9BE9B; border-radius: 12px; cursor: pointer; font-weight: 700; font-size: 14px;">
                        <input type="radio" name="status_hadir" value="hadir" @checked(old('status_hadir', $tamu->status_hadir) === 'hadir') style="width: 18px; height: 18px;">
                        Hadir
                    </label>
                    <label style="display: flex; align-items: center; gap: 10px; padding: 12px 14px; border: 1.5px solid #C9BE9B; border-radius: 12px; cursor: pointer; font-weight: 700; font-size: 14px;">
                        <input type="radio" name="status_hadir" value="tidak" @checked(old('status_hadir', $tamu->status_hadir) === 'tidak') style="width: 18px; height: 18px;">
                        Tidak hadir
                    </label>
                </div>
                @error('status_hadir')<p style="margin: 8px 0 0; color: #9F1239; font-size: 12.5px; font-weight: 600">{{ $message }}</p>@enderror

                <label style="display: block; margin-top: 16px;">
                    <span style="display: block; margin-bottom: 6px; font-size: 11px; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; color: #8A6D1F">Jumlah yang hadir</span>
                    <input type="number" name="jumlah_hadir" min="1" max="10" value="{{ old('jumlah_hadir', $tamu->jumlah_hadir ?: $tamu->jumlah_orang) }}" style="width: 100%; box-sizing: border-box; padding: 12px 14px; border: 1.5px solid #C9BE9B; border-radius: 12px; font-size: 15px; font-family: inherit;">
                </label>

                <label style="display: block; margin-top: 14px;">
                    <span style="display: block; margin-bottom: 6px; font-size: 11px; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; color: #8A6D1F">Ucapan / pesan (boleh dikosongkan)</span>
                    <textarea name="pesan" rows="3" maxlength="300" style="width: 100%; box-sizing: border-box; padding: 12px 14px; border: 1.5px solid #C9BE9B; border-radius: 12px; font-size: 14px; font-family: inherit; resize: vertical;">{{ old('pesan', $tamu->pesan) }}</textarea>
                </label>

                <button type="submit" style="margin-top: 18px; width: 100%; padding: 14px 18px; border: 0; border-radius: 999px; background: #0B3A22; color: #F6EFD9; font-weight: 800; font-size: 15px; font-family: inherit; cursor: pointer;">Kirim Konfirmasi</button>
                <p style="margin: 10px 0 0; text-align: center; font-size: 11.5px; color: #8A6D1F">Konfirmasi dapat dikirim ulang bila ada perubahan.</p>
            </form>
        </div>
    </section>

    {{-- ================= PENUTUP ================= --}}
    <section style="position: relative; padding: 72px 20px 88px; text-align: center; background: radial-gradient(ellipse 60% 70% at 50% 100%, #1C6B3E 0%, #0F4A2B 55%, #0B3A22 100%); border-top: 1px solid rgba(212,180,90,.35);">
        <div style="max-width: 640px; margin: 0 auto;">
            <div style="width: 60px; height: 60px; margin: 0 auto 28px; border-radius: 50%; border: 3px solid #D4B45A; display: flex; align-items: center; justify-content: center; font-family: 'Cinzel Decorative', serif; font-size: 30px; font-weight: 900">7</div>
            <p style="margin: 0; font-size: 16px; line-height: 1.8; color: #E8E1C8">Merupakan suatu kehormatan dan kebahagiaan bagi kami apabila Bapak/Ibu berkenan hadir memberikan dukungan serta doa restu bagi putra-putri kita.</p>
            <div aria-hidden="true" style="width: 10px; height: 10px; margin: 32px auto; background: #D4B45A; transform: rotate(45deg)"></div>
            <p style="margin: 0; font-family: 'Cormorant Garamond', serif; font-style: italic; font-size: clamp(22px, 5.4vw, 30px); color: #E9CF7E">Wassalamu'alaikum Warahmatullahi Wabarakatuh</p>

            <div class="kartu" style="max-width: 400px; margin: 36px auto 0; padding: 24px 20px;">
                <p style="margin: 0; font-size: 11.5px; font-weight: 700; letter-spacing: .2em; color: #8A6D1F">HORMAT KAMI,</p>
                <p style="margin: 10px 0 4px; font-family: 'Cinzel Decorative', serif; font-weight: 900; font-size: 22px">Panitia {{ $acara['judul'] }} 2026</p>
                <p style="margin: 0; font-size: 14px; font-weight: 600">{{ $acara['penyelenggara'] }}</p>
            </div>
        </div>
    </section>

    <footer style="padding: 24px 20px; text-align: center; font-size: 12.5px; color: #B9B08F; border-top: 1px solid rgba(212,180,90,.25)">
        {{ $acara['judul'] }} 2026 · {{ $acara['penyelenggara'] }} · {{ $acara['kota'] }}
    </footer>
</div>
</body>
</html>
