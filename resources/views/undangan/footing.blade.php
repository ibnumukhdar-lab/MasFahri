<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Footing {{ $acara['judul'] }} 2026 — Pilih Penampilan Favorit</title>
<meta name="robots" content="noindex, nofollow">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cinzel+Decorative:wght@700;900&family=Cormorant+Garamond:ital,wght@0,500;0,600;1,500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
    * { box-sizing: border-box; }
    body { margin: 0; background: #0B3A22; color: #F6EFD9; font-family: 'Plus Jakarta Sans', system-ui, sans-serif; }
    a { color: #E9CF7E; }
    .wrap { max-width: 820px; margin: 0 auto; padding: 26px 16px 60px; }
    .kicker { margin: 0; text-align: center; font-size: 11px; font-weight: 800; letter-spacing: .22em; color: #E9CF7E; }
    h1 { margin: 8px 0 4px; text-align: center; font-family: 'Cinzel Decorative', serif; font-size: clamp(26px, 7vw, 44px); line-height: 1.1; }
    .sub { margin: 0 0 18px; text-align: center; font-size: 13px; color: #CFC6A8; }
    .kartu { background: #FBF6E9; color: #0B3A22; border: 2px solid #D4B45A; border-radius: 18px; padding: 18px; }
    .info { margin: 0 0 16px; padding: 12px 14px; border-radius: 12px; font-size: 13px; font-weight: 600; }
    .info.ok { background: #E9F7EC; border: 1.5px solid #7CC48A; color: #14532D; }
    .info.warn { background: #FFF7E6; border: 1.5px solid #E9C46A; color: #7C4A03; }

    .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 10px; }
    .pilih { position: relative; display: block; cursor: pointer; }
    .pilih input { position: absolute; opacity: 0; width: 1px; height: 1px; }
    .pilih .isi { display: flex; align-items: center; gap: 10px; min-height: 62px; padding: 10px 12px; border: 2px solid #D4B45A; border-radius: 14px; background: #fff; color: #0B3A22; transition: background .15s, transform .1s; }
    .pilih .no { flex: none; width: 30px; height: 30px; border-radius: 50%; border: 1.5px solid #B8962F; display: flex; align-items: center; justify-content: center; font-family: 'Cormorant Garamond', serif; font-weight: 600; font-size: 16px; }
    .pilih .nama { font-weight: 700; font-size: 13px; line-height: 1.25; }
    .pilih input:checked + .isi { background: #E9CF7E; box-shadow: 0 0 0 3px rgba(233,207,126,.3); }
    .pilih input:focus-visible + .isi { outline: 3px solid #93c5fd; outline-offset: 2px; }

    .baris { margin-top: 14px; display: grid; gap: 10px; grid-template-columns: 1fr 1fr; }
    label.blok { display: block; }
    label.blok span { display: block; margin-bottom: 6px; font-size: 10.5px; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; color: #8A6D1F; }
    input[type=text], select { width: 100%; padding: 11px 12px; border: 1.5px solid #C9BE9B; border-radius: 11px; font-size: 14px; font-family: inherit; background: #fff; color: #0B3A22; }
    .tombol { margin-top: 16px; width: 100%; padding: 14px 18px; border: 0; border-radius: 999px; background: #0B3A22; color: #F6EFD9; font-weight: 800; font-size: 15px; font-family: inherit; cursor: pointer; }
    .tombol[disabled] { opacity: .6; cursor: not-allowed; }
    .tautan { margin-top: 12px; text-align: center; font-size: 12.5px; font-weight: 700; }
    .kaki { margin-top: 18px; text-align: center; font-size: 11.5px; color: #B9B08F; }
    @media (max-width: 560px) { .baris { grid-template-columns: 1fr; } }
</style>
</head>
<body>
<div class="wrap">
    <p class="kicker">FOOTING PENAMPILAN · {{ strtoupper($acara['judul']) }} 2026</p>
    <h1>Pilih Penampilan Favorit</h1>
    <p class="sub">12 penampilan · {{ $acara['hari'] }} · {{ $acara['lokasi'] }}</p>

    @if($sukses)
        <div class="info ok">{{ $sukses }}</div>
    @endif
    @if($galat)
        <div class="info warn">{{ $galat }}</div>
    @endif

    <div class="kartu">
        @if($status === 'tutup')
            <div class="info warn" style="margin:0">
                Pemungutan suara sudah <strong>ditutup</strong>. Terima kasih atas partisipasi Bapak/Ibu.
            </div>
            <p class="tautan"><a href="{{ route('footing.hasil') }}">Lihat hasil footing →</a></p>
        @elseif($sudah)
            <div class="info warn" style="margin:0">
                Perangkat ini sudah mengirim suara untuk
                <strong>No. {{ $sudah->penampilan }} — {{ $acara['penampilan'][$sudah->penampilan - 1] ?? '' }}</strong>.
                Satu perangkat hanya bisa memilih satu kali.
            </div>
            <p class="tautan"><a href="{{ route('footing.hasil') }}">Lihat hasil footing →</a></p>
        @else
            <form method="POST" action="{{ route('footing.simpan') }}">
                @csrf

                <div class="grid">
                    @foreach($acara['penampilan'] as $i => $nama)
                        <label class="pilih">
                            <input type="radio" name="penampilan" value="{{ $i + 1 }}" @checked((int) old('penampilan') === $i + 1)>
                            <span class="isi">
                                <span class="no">{{ $i + 1 }}</span>
                                <span class="nama">{{ $nama }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
                @error('penampilan')<p style="margin:8px 0 0; color:#9F1239; font-size:12.5px; font-weight:700">{{ $message }}</p>@enderror

                <div class="baris">
                    <label class="blok">
                        <span>Nama (boleh dikosongkan)</span>
                        <input type="text" name="nama" maxlength="100" value="{{ old('nama') }}" placeholder="Nama Bapak/Ibu">
                    </label>
                    <label class="blok">
                        <span>Sebagai</span>
                        <select name="kategori">
                            <option value="">— pilih (boleh kosong) —</option>
                            @foreach($kategori as $kunci => $label)
                                <option value="{{ $kunci }}" @selected(old('kategori') === $kunci)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                </div>

                <button type="submit" class="tombol">Kirim Suara Saya</button>
                <p class="kaki">Satu perangkat hanya bisa memilih satu kali. Suara tidak dapat diubah setelah dikirim.</p>
            </form>
        @endif
    </div>

    <p class="kaki">{{ $total }} suara masuk · Hasil diperbarui langsung di halaman hasil.</p>
</div>
</body>
</html>
