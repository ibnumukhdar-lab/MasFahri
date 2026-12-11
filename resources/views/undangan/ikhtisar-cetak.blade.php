<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Ikhtisar Konfirmasi Undangan — {{ $acara['judul'] }} 2026</title>
<style>
    @page { size: A4 portrait; margin: 12mm 11mm; }
    * { box-sizing: border-box; }
    body { margin: 0; font-family: "Segoe UI", Tahoma, Arial, sans-serif; color: #0f172a; font-size: 10.5px; }
    .kop { display: flex; justify-content: space-between; align-items: flex-end; border-bottom: 2px solid #0B3A22; padding-bottom: 6px; margin-bottom: 10px; }
    .kop h1 { margin: 0; font-size: 15px; }
    .kop h2 { margin: 2px 0 0; font-size: 11.5px; font-weight: 600; color: #334155; }
    .kop .ket { text-align: right; font-size: 9.5px; color: #475569; line-height: 1.5; }
    .angka { display: flex; gap: 8px; margin-bottom: 10px; }
    .angka div { flex: 1; border: 1px solid #cbd5e1; border-radius: 8px; padding: 6px 8px; }
    .angka b { display: block; font-size: 16px; }
    .angka span { font-size: 8.5px; text-transform: uppercase; letter-spacing: .05em; color: #475569; }
    h3 { margin: 12px 0 4px; font-size: 11.5px; }
    table { width: 100%; border-collapse: collapse; }
    th, td { border: 1px solid #cbd5e1; padding: 4px 5px; vertical-align: top; }
    thead th { background: #eef2f7; font-size: 8.6px; text-transform: uppercase; letter-spacing: .04em; }
    td { font-size: 9.6px; }
    tr { page-break-inside: avoid; }
    .c { text-align: center; }
    .nama { font-weight: 700; }
    .kaki { margin-top: 16px; display: flex; justify-content: space-between; font-size: 9px; color: #475569; }
    .tanda { width: 220px; text-align: center; margin-top: 22px; }
    .garis { margin-top: 34px; border-top: 1px solid #334155; padding-top: 3px; }
</style>
</head>
<body onload="window.print()">

<div class="kop">
    <div>
        <h1>IKHTISAR KONFIRMASI UNDANGAN {{ $acara['judul'] }} 2026</h1>
        <h2>{{ $acara['penyelenggara'] }} · {{ $acara['hari'] }} · {{ $acara['waktu'] }}</h2>
    </div>
    <div class="ket">
        <div>Dicetak: {{ now()->format('d/m/Y H:i') }}</div>
        <div>{{ $kategori ? 'Kategori: ' . (\App\Models\Undangan::KATEGORI[$kategori] ?? $kategori) : 'Semua kategori' }}</div>
    </div>
</div>

<div class="angka">
    <div><b>{{ $ringkas['diundang'] }}</b><span>Diundang</span></div>
    <div><b>{{ $ringkas['konfirmasi'] }}</b><span>Konfirmasi</span></div>
    <div><b>{{ $ringkas['hadir_orang'] }}</b><span>Orang hadir</span></div>
    <div><b>{{ $ringkas['tidak_baris'] }}</b><span>Tidak hadir</span></div>
    <div><b>{{ $ringkas['belum'] }}</b><span>Belum (pribadi)</span></div>
</div>

<h3>SIAP HADIR — {{ $hadir->count() }} konfirmasi · {{ $hadir->sum('jumlah_hadir') }} orang</h3>
<table>
    <thead>
        <tr><th class="c" style="width:26px">No</th><th>Nama</th><th style="width:80px">Unit</th><th style="width:90px">Undangan</th><th class="c" style="width:40px">Jml</th><th style="width:85px">Waktu</th><th>Pesan</th></tr>
    </thead>
    <tbody>
        @forelse($hadir as $i => $k)
            <tr>
                <td class="c">{{ $i + 1 }}</td>
                <td class="nama">{{ $k->nama }}</td>
                <td>{{ $k->unit ?: '—' }}</td>
                <td>{{ $k->undangan->nama_tamu ?? '—' }}</td>
                <td class="c">{{ $k->jumlah_hadir ?? 1 }}</td>
                <td>{{ $k->updated_at?->format('d/m H:i') }}</td>
                <td>{{ $k->pesan ?: '—' }}</td>
            </tr>
        @empty
            <tr><td colspan="7" class="c">Belum ada konfirmasi hadir.</td></tr>
        @endforelse
    </tbody>
</table>

<h3>TIDAK HADIR — {{ $tidak->count() }} konfirmasi</h3>
<table>
    <thead>
        <tr><th class="c" style="width:26px">No</th><th>Nama</th><th style="width:80px">Unit</th><th style="width:110px">Undangan</th><th style="width:85px">Waktu</th><th>Alasan / pesan</th></tr>
    </thead>
    <tbody>
        @forelse($tidak as $i => $k)
            <tr>
                <td class="c">{{ $i + 1 }}</td>
                <td class="nama">{{ $k->nama }}</td>
                <td>{{ $k->unit ?: '—' }}</td>
                <td>{{ $k->undangan->nama_tamu ?? '—' }}</td>
                <td>{{ $k->updated_at?->format('d/m H:i') }}</td>
                <td>{{ $k->pesan ?: '—' }}</td>
            </tr>
        @empty
            <tr><td colspan="6" class="c">Belum ada yang menyatakan tidak hadir.</td></tr>
        @endforelse
    </tbody>
</table>

<div class="kaki">
    <div>Dokumen ini dihasilkan dari panel SIAKAD — data konfirmasi tamu undangan {{ $acara['judul'] }} 2026.</div>
    <div class="tanda">
        <div>Panitia {{ $acara['judul'] }} 2026</div>
        <div class="garis">&nbsp;</div>
    </div>
</div>

</body>
</html>
