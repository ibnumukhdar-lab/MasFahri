<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Hasil Footing {{ $acara['judul'] }} 2026</title>
<meta name="robots" content="noindex, nofollow">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cinzel+Decorative:wght@700;900&family=Cormorant+Garamond:ital,wght@0,500;0,600;1,500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
    * { box-sizing: border-box; }
    body { margin: 0; background: radial-gradient(ellipse 70% 60% at 50% 0%, #14512F 0%, #0B3A22 60%, #082B19 100%); min-height: 100vh; color: #F6EFD9; font-family: 'Plus Jakarta Sans', system-ui, sans-serif; }
    .wrap { max-width: 980px; margin: 0 auto; padding: 22px 16px 50px; }
    .kicker { margin: 0; text-align: center; font-size: 11px; font-weight: 800; letter-spacing: .22em; color: #E9CF7E; }
    h1 { margin: 6px 0 4px; text-align: center; font-family: 'Cinzel Decorative', serif; font-size: clamp(24px, 6vw, 40px); }
    .sub { margin: 0 0 16px; text-align: center; font-size: 12.5px; color: #CFC6A8; }
    .info { margin: 0 0 14px; padding: 11px 14px; border-radius: 11px; font-size: 12.5px; font-weight: 700; text-align: center; }
    .info.ok { background: rgba(34,197,94,.14); border: 1px solid rgba(134,239,172,.5); color: #DCFCE7; }
    .info.warn { background: rgba(233,196,106,.15); border: 1px solid rgba(233,196,106,.55); color: #FDE68A; }
    .papan { background: rgba(251,246,233,.06); border: 1px solid rgba(212,180,90,.35); border-radius: 18px; padding: 14px; }
    .atas { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; justify-content: space-between; margin-bottom: 12px; }
    .total { font-size: 13px; color: #CFC6A8; }
    .total b { font-size: 22px; color: #F6EFD9; }
    .pil { display: inline-block; padding: 4px 10px; border-radius: 999px; font-size: 10.5px; font-weight: 800; letter-spacing: .06em; }
    .pil.live { background: #14532D; color: #BBF7D0; border: 1px solid #22C55E; }
    .pil.tutup { background: #4C1D1D; color: #FECACA; border: 1px solid #EF4444; }

    .baris { display: grid; grid-template-columns: 34px 1fr auto; gap: 10px; align-items: center; padding: 10px 8px; border-radius: 12px; }
    .baris + .baris { margin-top: 4px; }
    .baris.top { background: linear-gradient(90deg, rgba(233,207,126,.22), rgba(233,207,126,.05)); border: 1px solid rgba(233,207,126,.55); }
    .rank { font-family: 'Cormorant Garamond', serif; font-size: 20px; font-weight: 600; text-align: center; color: #E9CF7E; }
    .nama { min-width: 0; }
    .nama .judul { font-size: 14px; font-weight: 700; display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
    .nama .no { display: inline-flex; align-items: center; justify-content: center; min-width: 22px; height: 22px; padding: 0 6px; border-radius: 999px; border: 1px solid #B8962F; font-size: 11px; font-weight: 800; color: #E9CF7E; }
    .jalur { margin-top: 6px; height: 9px; border-radius: 999px; background: rgba(255,255,255,.09); overflow: hidden; }
    .isi { height: 100%; border-radius: 999px; background: linear-gradient(90deg, #D4B45A, #E9CF7E); transition: width .6s ease; }
    .angka { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
    .angka b { font-size: 20px; }
    .angka span { display: block; font-size: 11px; color: #CFC6A8; }

    .kaki { margin-top: 16px; display: flex; flex-wrap: wrap; gap: 10px; justify-content: space-between; align-items: center; font-size: 11.5px; color: #B9B08F; }
    .tombol { display: inline-flex; align-items: center; gap: 6px; padding: 9px 14px; border-radius: 999px; border: 1px solid rgba(212,180,90,.5); background: rgba(0,0,0,.2); color: #F6EFD9; font-size: 12px; font-weight: 800; text-decoration: none; cursor: pointer; font-family: inherit; }
    .top3 .rank { font-size: 24px; }
    @media (max-width: 560px) {
        .baris { grid-template-columns: 26px 1fr auto; gap: 8px; }
        .angka b { font-size: 17px; }
    }
</style>
</head>
<body>
<div class="wrap">
    <p class="kicker">HASIL FOOTING PENAMPILAN · {{ strtoupper($acara['judul']) }} 2026</p>
    <h1>Papan Hasil Sementara</h1>
    <p class="sub">{{ $acara['hari'] }} · {{ $acara['lokasi'] }}</p>

    @if($sukses)<div class="info ok">{{ $sukses }}</div>@endif
    @if($galat)<div class="info warn">{{ $galat }}</div>@endif

    <div class="papan">
        <div class="atas">
            <div class="total">Total suara masuk: <b id="total">{{ number_format($hasil['total'], 0, ',', '.') }}</b></div>
            <div>
                <span id="pilStatus" class="pil {{ $status === 'tutup' ? 'tutup' : 'live' }}">{{ $status === 'tutup' ? 'DITUTUP' : 'LIVE' }}</span>
                <span style="font-size:11.5px;color:#B9B08F; margin-left:6px">diperbarui <span id="jam">{{ now()->format('H:i:s') }}</span></span>
            </div>
        </div>

        <div id="daftar" class="top3">
            @foreach($hasil['baris'] as $b)
                <div class="baris {{ $b['rank'] === 1 && $b['suara'] > 0 ? 'top' : '' }}" data-nomor="{{ $b['nomor'] }}">
                    <div class="rank">{{ $b['rank'] }}</div>
                    <div class="nama">
                        <div class="judul"><span class="no">{{ $b['nomor'] }}</span> {{ $b['nama'] }} @if($b['penutup'])<span style="font-size:10px;color:#E9CF7E;border:1px solid rgba(233,207,126,.5);border-radius:999px;padding:1px 7px">PENUTUP</span>@endif</div>
                        <div class="jalur"><div class="isi" style="width: {{ max($b['persen'], $b['suara'] > 0 ? 3 : 0) }}%"></div></div>
                    </div>
                    <div class="angka"><b>{{ number_format($b['suara'], 0, ',', '.') }}</b><span>{{ $b['persen'] }}%</span></div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="kaki">
        <span>Halaman ini menyegarkan sendiri setiap 8 detik.</span>
        <span>
            <a class="tombol" href="{{ route('footing.index') }}">← Kembali ke footing</a>
            <button type="button" class="tombol" id="layar">⛶ Layar penuh</button>
        </span>
    </div>
</div>

<script>
(function () {
    var daftar = document.getElementById('daftar');
    var totalEl = document.getElementById('total');
    var jamEl = document.getElementById('jam');
    var pil = document.getElementById('pilStatus');

    function gambar(data) {
        totalEl.textContent = new Intl.NumberFormat('id-ID').format(data.total);
        jamEl.textContent = data.diperbarui;
        pil.textContent = data.status === 'tutup' ? 'DITUTUP' : 'LIVE';
        pil.className = 'pil ' + (data.status === 'tutup' ? 'tutup' : 'live');

        daftar.innerHTML = '';
        data.baris.forEach(function (b, i) {
            var baris = document.createElement('div');
            baris.className = 'baris' + (b.rank === 1 && b.suara > 0 ? ' top' : '');

            var rank = document.createElement('div');
            rank.className = 'rank';
            rank.textContent = b.rank;

            var nama = document.createElement('div');
            nama.className = 'nama';
            var judul = document.createElement('div');
            judul.className = 'judul';
            var no = document.createElement('span');
            no.className = 'no';
            no.textContent = b.nomor;
            judul.appendChild(no);
            judul.appendChild(document.createTextNode(' ' + b.nama));
            var jalur = document.createElement('div');
            jalur.className = 'jalur';
            var isi = document.createElement('div');
            isi.className = 'isi';
            isi.style.width = (b.suara > 0 ? Math.max(b.persen, 3) : 0) + '%';
            jalur.appendChild(isi);
            nama.appendChild(judul);
            nama.appendChild(jalur);

            var angka = document.createElement('div');
            angka.className = 'angka';
            var bb = document.createElement('b');
            bb.textContent = new Intl.NumberFormat('id-ID').format(b.suara);
            var sp = document.createElement('span');
            sp.textContent = b.persen + '%';
            angka.appendChild(bb);
            angka.appendChild(sp);

            baris.appendChild(rank);
            baris.appendChild(nama);
            baris.appendChild(angka);
            daftar.appendChild(baris);
        });
    }

    function segarkan() {
        fetch('{{ route('footing.data') }}', { headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(gambar)
            .catch(function () {});
    }

    setInterval(segarkan, 8000);

    document.getElementById('layar').addEventListener('click', function () {
        if (!document.fullscreenElement) {
            document.documentElement.requestFullscreen && document.documentElement.requestFullscreen();
        } else {
            document.exitFullscreen && document.exitFullscreen();
        }
    });
})();
</script>
</body>
</html>
