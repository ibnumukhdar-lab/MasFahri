<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Hasil Footing {{ $acara['judul'] }} 2026</title>
<meta name="robots" content="noindex, nofollow">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cinzel+Decorative:wght@700;900&family=Cormorant+Garamond:ital,wght@0,500;0,600;1,500&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
    * { box-sizing: border-box; }
    html, body { margin: 0; height: 100%; }
    body {
        background:
            radial-gradient(ellipse 70% 55% at 50% -5%, #17603A 0%, #0B3A22 55%, #062417 100%);
        color: #F6EFD9;
        font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
        overflow: hidden;
    }
    a { color: #E9CF7E; }

    .papan { height: 100vh; display: flex; flex-direction: column; padding: clamp(14px, 1.6vw, 28px) clamp(16px, 2vw, 40px) clamp(12px, 1.4vw, 22px); gap: clamp(10px, 1.2vh, 18px); }

    /* ---------- kepala ---------- */
    .kepala { display: flex; align-items: flex-end; justify-content: space-between; gap: 16px; flex-wrap: wrap; }
    .kicker { margin: 0; font-size: clamp(9px, .72vw, 12px); font-weight: 800; letter-spacing: .26em; color: #E9CF7E; }
    h1 { margin: 4px 0 0; font-family: 'Cinzel Decorative', serif; font-size: clamp(26px, 2.9vw, 54px); line-height: 1; letter-spacing: .01em; }
    .sub { margin: 6px 0 0; font-size: clamp(10px, .8vw, 13px); color: #CFC6A8; }

    .kanan { text-align: right; display: flex; flex-direction: column; align-items: flex-end; gap: 6px; }
    .total { font-size: clamp(10px, .8vw, 13px); color: #CFC6A8; letter-spacing: .04em; }
    .total b { display: block; font-size: clamp(28px, 2.6vw, 46px); line-height: 1; color: #F6EFD9; font-variant-numeric: tabular-nums; }
    .statusbaris { display: flex; align-items: center; gap: 8px; }
    .pil { display: inline-flex; align-items: center; gap: 7px; padding: 5px 12px; border-radius: 999px; font-size: clamp(9px, .7vw, 11.5px); font-weight: 800; letter-spacing: .08em; }
    .pil.live { background: rgba(34,197,94,.12); color: #BBF7D0; border: 1px solid rgba(74,222,128,.6); }
    .pil.tutup { background: rgba(239,68,68,.14); color: #FECACA; border: 1px solid rgba(248,113,113,.6); }
    .titik { width: 8px; height: 8px; border-radius: 50%; background: #4ADE80; box-shadow: 0 0 0 0 rgba(74,222,128,.7); animation: denyut 1.8s infinite; }
    .pil.tutup .titik { background: #F87171; animation: none; }
    @keyframes denyut { 0% { box-shadow: 0 0 0 0 rgba(74,222,128,.55); } 70% { box-shadow: 0 0 0 10px rgba(74,222,128,0); } 100% { box-shadow: 0 0 0 0 rgba(74,222,128,0); } }
    .jam { font-size: clamp(9px, .72vw, 11.5px); color: #B9B08F; font-variant-numeric: tabular-nums; }

    /* ---------- podium ---------- */
    .podium { display: grid; grid-template-columns: 1fr 1.22fr 1fr; gap: clamp(8px, 1vw, 18px); align-items: end; }
    .podium .kartu { position: relative; border-radius: clamp(14px, 1.3vw, 22px); border: 2px solid rgba(212,180,90,.45); background: linear-gradient(180deg, rgba(251,246,233,.10), rgba(251,246,233,.04)); padding: clamp(12px, 1.2vw, 22px); text-align: center; transition: transform .35s ease, box-shadow .35s ease; cursor: pointer; }
    .podium .kartu:hover, .podium .kartu.sorot { transform: translateY(-4px); box-shadow: 0 18px 40px rgba(0,0,0,.35); }
    .podium .juara1 { background: linear-gradient(180deg, rgba(233,207,126,.26), rgba(233,207,126,.08)); border-color: #E9CF7E; box-shadow: 0 0 0 5px rgba(233,207,126,.10), 0 22px 50px rgba(0,0,0,.35); padding-block: clamp(18px, 1.8vw, 32px); }
    .medali { font-family: 'Cormorant Garamond', serif; font-size: clamp(15px, 1.3vw, 22px); font-weight: 600; letter-spacing: .08em; color: #E9CF7E; }
    .podium .nomor { margin: clamp(4px, .5vw, 8px) auto; width: clamp(34px, 3vw, 54px); height: clamp(34px, 3vw, 54px); border-radius: 50%; border: 2px solid currentColor; display: flex; align-items: center; justify-content: center; font-family: 'Cormorant Garamond', serif; font-size: clamp(18px, 1.6vw, 28px); font-weight: 600; }
    .podium .nama { font-size: clamp(15px, 1.55vw, 30px); font-weight: 800; line-height: 1.15; }
    .podium .suara { margin-top: 6px; font-size: clamp(22px, 2.2vw, 40px); font-weight: 800; color: #E9CF7E; font-variant-numeric: tabular-nums; line-height: 1; }
    .podium .ket { font-size: clamp(9px, .75vw, 12px); color: #CFC6A8; margin-top: 4px; }
    .podium .jalur { margin-top: clamp(8px, .8vw, 12px); height: clamp(5px, .45vw, 8px); border-radius: 999px; background: rgba(255,255,255,.10); overflow: hidden; }
    .podium .isi { height: 100%; border-radius: 999px; background: linear-gradient(90deg, #D4B45A, #F3E3A8); transition: width .8s cubic-bezier(.2,.8,.2,1); }
    .podium .juara1 .isi { background: linear-gradient(90deg, #E9CF7E, #FFF3C4); }

    /* ---------- sisa peserta ---------- */
    .sisanya { flex: 1 1 auto; display: grid; grid-template-columns: repeat(3, 1fr); gap: clamp(6px, .7vw, 12px); align-content: start; overflow: hidden; }
    .baris { display: grid; grid-template-columns: auto 1fr auto; gap: clamp(6px, .7vw, 12px); align-items: center; padding: clamp(6px, .6vw, 11px) clamp(8px, .8vw, 14px); border-radius: clamp(9px, .8vw, 14px); border: 1px solid rgba(212,180,90,.22); background: rgba(251,246,233,.04); }
    .baris.top { border-color: rgba(233,207,126,.45); }
    .baris .rank { width: clamp(20px, 1.6vw, 28px); text-align: center; font-family: 'Cormorant Garamond', serif; font-size: clamp(13px, 1.1vw, 19px); font-weight: 600; color: #E9CF7E; }
    .baris .judul { display: flex; align-items: center; gap: 8px; font-size: clamp(11px, .95vw, 17px); font-weight: 700; line-height: 1.2; }
    .baris .no { flex: none; display: inline-flex; align-items: center; justify-content: center; min-width: clamp(19px, 1.5vw, 26px); height: clamp(19px, 1.5vw, 26px); padding: 0 5px; border-radius: 999px; border: 1px solid rgba(184,150,47,.7); font-size: clamp(8px, .65vw, 11px); font-weight: 800; color: #E9CF7E; }
    .baris .jalur { margin-top: 5px; height: clamp(4px, .3vw, 6px); border-radius: 999px; background: rgba(255,255,255,.08); overflow: hidden; }
    .baris .isi { height: 100%; border-radius: 999px; background: linear-gradient(90deg, rgba(212,180,90,.75), rgba(233,207,126,.95)); transition: width .8s cubic-bezier(.2,.8,.2,1); }
    .baris .angka { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
    .baris .angka b { display: block; font-size: clamp(12px, 1.05vw, 19px); line-height: 1.05; }
    .baris .angka span { font-size: clamp(8px, .62vw, 11px); color: #CFC6A8; }
    .kecil { font-size: clamp(8px, .6vw, 10px); border: 1px solid rgba(233,207,126,.5); color: #E9CF7E; border-radius: 999px; padding: 1px 6px; font-weight: 800; letter-spacing: .04em; }

    .kosong { grid-column: 1 / -1; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 8px; color: #CFC6A8; font-size: clamp(12px, 1vw, 16px); font-weight: 600; padding: 4vh 0; }
    .kosong b { font-family: 'Cormorant Garamond', serif; font-size: clamp(30px, 3vw, 54px); color: #E9CF7E; }

    /* ---------- kaki ---------- */
    .kaki { display: flex; align-items: center; justify-content: space-between; gap: 12px; font-size: clamp(9px, .72vw, 11.5px); color: #B9B08F; border-top: 1px solid rgba(212,180,90,.22); padding-top: clamp(8px, .8vh, 12px); }
    .tombol { display: inline-flex; align-items: center; gap: 7px; padding: clamp(7px, .6vw, 10px) clamp(11px, 1vw, 16px); border-radius: 999px; border: 1px solid rgba(212,180,90,.5); background: rgba(0,0,0,.22); color: #F6EFD9; font-size: clamp(9px, .72vw, 12px); font-weight: 800; text-decoration: none; cursor: pointer; font-family: inherit; }
    .tombol:hover { background: rgba(233,207,126,.14); }

    @media (max-width: 900px) {
        body { overflow: auto; }
        .papan { height: auto; min-height: 100vh; }
        .podium { grid-template-columns: 1fr; }
        .sisanya { grid-template-columns: 1fr; overflow: visible; }
        .kepala { align-items: flex-start; }
        .kanan { align-items: flex-start; text-align: left; }
    }
    @media (min-width: 901px) and (max-height: 720px) {
        .podium .kartu { padding-block: 10px; }
        .podium .suara { font-size: 26px; }
    }
</style>
</head>
<body>
<div class="papan">
    <header class="kepala">
        <div>
            <p class="kicker">HASIL FOOTING PENAMPILAN · {{ strtoupper($acara['judul']) }} 2026</p>
            <h1>Papan Hasil</h1>
            <p class="sub">{{ $acara['hari'] }} · {{ $acara['lokasi'] }}</p>
        </div>
        <div class="kanan">
            <div class="total">Total suara masuk <b id="total">{{ number_format($hasil['total'], 0, ',', '.') }}</b></div>
            <div class="statusbaris">
                <span id="pilStatus" class="pil {{ $status === 'tutup' ? 'tutup' : 'live' }}"><span class="titik"></span><span id="teksStatus">{{ $status === 'tutup' ? 'DITUTUP' : 'LIVE' }}</span></span>
                <span class="jam">diperbarui <span id="jam">{{ now()->format('H:i:s') }}</span></span>
            </div>
        </div>
    </header>

    <section class="podium" id="podium" aria-label="Tiga penampilan teratas"></section>

    <section class="sisanya" id="sisanya" aria-label="Peringkat lainnya"></section>

    <footer class="kaki">
        <span>Hasil diperbarui otomatis setiap 8 detik · satu perangkat satu suara</span>
        <span style="display:flex; gap:8px; flex-wrap:wrap">
            <a class="tombol" href="{{ route('footing.index') }}">← Halaman voting</a>
            <button type="button" class="tombol" id="layar">⛶ Layar penuh</button>
        </span>
    </footer>
</div>

@php
    $dataAwal = [
        'status'     => $status,
        'total'      => $hasil['total'],
        'baris'      => $hasil['baris'],
        'diperbarui' => now()->format('H:i:s'),
    ];
@endphp
<script>
(function () {
    var podium = document.getElementById('podium');
    var sisanya = document.getElementById('sisanya');
    var totalEl = document.getElementById('total');
    var jamEl = document.getElementById('jam');
    var pil = document.getElementById('pilStatus');
    var teks = document.getElementById('teksStatus');
    var angka = new Intl.NumberFormat('id-ID');

    function kartuPodium(b, posisi) {
        var div = document.createElement('div');
        div.className = 'kartu ' + (posisi === 1 ? 'juara1' : '');
        div.dataset.nomor = b.nomor;

        var medali = document.createElement('div');
        medali.className = 'medali';
        medali.textContent = posisi === 1 ? 'JUARA 1' : (posisi === 2 ? 'JUARA 2' : 'JUARA 3');
        if (posisi === 2) { medali.style.color = '#D7DEE5'; }
        if (posisi === 3) { medali.style.color = '#E0A878'; }

        var nomor = document.createElement('div');
        nomor.className = 'nomor';
        nomor.textContent = b.nomor;
        if (posisi === 2) { nomor.style.color = '#D7DEE5'; }
        if (posisi === 3) { nomor.style.color = '#E0A878'; }

        var nama = document.createElement('div');
        nama.className = 'nama';
        nama.textContent = b.nama;

        var suara = document.createElement('div');
        suara.className = 'suara';
        suara.textContent = angka.format(b.suara);

        var ket = document.createElement('div');
        ket.className = 'ket';
        ket.textContent = 'suara · ' + b.persen + '%';

        var jalur = document.createElement('div');
        jalur.className = 'jalur';
        var isi = document.createElement('div');
        isi.className = 'isi';
        isi.style.width = (b.suara > 0 ? Math.max(b.persen, 3) : 0) + '%';
        jalur.appendChild(isi);

        div.appendChild(medali);
        div.appendChild(nomor);
        div.appendChild(nama);
        div.appendChild(suara);
        div.appendChild(ket);
        div.appendChild(jalur);

        div.addEventListener('click', function () {
            div.classList.toggle('sorot');
            if (document.fullscreenElement) { /* biarkan */ }
        });

        return div;
    }

    function barisKecil(b) {
        var row = document.createElement('div');
        row.className = 'baris' + (b.rank === 1 && b.suara > 0 ? ' top' : '');
        row.dataset.nomor = b.nomor;

        var rank = document.createElement('div');
        rank.className = 'rank';
        rank.textContent = b.rank;

        var tengah = document.createElement('div');
        var judul = document.createElement('div');
        judul.className = 'judul';
        var no = document.createElement('span');
        no.className = 'no';
        no.textContent = b.nomor;
        judul.appendChild(no);
        judul.appendChild(document.createTextNode(b.nama));
        if (b.penutup) {
            var kecil = document.createElement('span');
            kecil.className = 'kecil';
            kecil.textContent = 'PENUTUP';
            judul.appendChild(kecil);
        }
        var jalur = document.createElement('div');
        jalur.className = 'jalur';
        var isi = document.createElement('div');
        isi.className = 'isi';
        isi.style.width = (b.suara > 0 ? Math.max(b.persen, 3) : 0) + '%';
        jalur.appendChild(isi);
        tengah.appendChild(judul);
        tengah.appendChild(jalur);

        var kanan = document.createElement('div');
        kanan.className = 'angka';
        var b1 = document.createElement('b');
        b1.textContent = angka.format(b.suara);
        var s1 = document.createElement('span');
        s1.textContent = b.persen + '%';
        kanan.appendChild(b1);
        kanan.appendChild(s1);

        row.appendChild(rank);
        row.appendChild(tengah);
        row.appendChild(kanan);

        return row;
    }

    function gambar(data) {
        totalEl.textContent = angka.format(data.total);
        jamEl.textContent = data.diperbarui;
        teks.textContent = data.status === 'tutup' ? 'DITUTUP' : 'LIVE';
        pil.className = 'pil ' + (data.status === 'tutup' ? 'tutup' : 'live');

        podium.innerHTML = '';
        sisanya.innerHTML = '';

        if (!data.baris.length || data.total === 0) {
            var kosong = document.createElement('div');
            kosong.className = 'kosong';
            var b = document.createElement('b');
            b.textContent = '0';
            kosong.appendChild(b);
            kosong.appendChild(document.createTextNode('Belum ada suara masuk — tunggu tamu memindai dan memilih.'));
            sisanya.appendChild(kosong);
            return;
        }

        var top = data.baris.slice(0, 3);
        var lain = data.baris.slice(3);

        // urutan podium: juara 2, 1, 3
        var susun = [];
        if (top[1]) susun.push([top[1], 2]);
        if (top[0]) susun.push([top[0], 1]);
        if (top[2]) susun.push([top[2], 3]);
        susun.forEach(function (pasangan) {
            podium.appendChild(kartuPodium(pasangan[0], pasangan[1]));
        });

        lain.forEach(function (b) {
            sisanya.appendChild(barisKecil(b));
        });
    }

    function segarkan() {
        fetch('{{ route('footing.data') }}', { headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(gambar)
            .catch(function () {});
    }

    // Data awal dari server supaya papan langsung terisi walau JS telat.
    gambar(@json($dataAwal));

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
