<x-filament-panels::page>
    <style>
        .ft-cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 10px; margin-bottom: 16px; }
        .ft-card { background: #fff; border: 1px solid #e6edf5; border-radius: 14px; padding: 12px 14px; }
        .ft-card b { display: block; font-size: 24px; color: #1f3a5f; line-height: 1.15; }
        .ft-card span { display: block; margin-top: 2px; font-size: 10.5px; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; color: #64748b; }
        .ft-card.hijau { background: #f0fdf4; border-color: #bbf7d0; } .ft-card.hijau b { color: #15803d; }
        .ft-card.merah { background: #fff1f2; border-color: #fecdd3; } .ft-card.merah b { color: #9f1239; }

        .ft-bar { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 16px; }
        .ft-tombol { border: 1px solid #cbd5e1; background: #fff; color: #334155; border-radius: 10px; padding: 8px 14px; font-size: 12.5px; font-weight: 800; cursor: pointer; }
        .ft-tombol.hijau { background: #15803d; border-color: #15803d; color: #fff; }
        .ft-tombol.merah { background: #b91c1c; border-color: #b91c1c; color: #fff; }
        .ft-tombol.aktif { box-shadow: 0 0 0 3px rgba(31,58,95,.18); }

        .ft-seksi { background: #fff; border: 1px solid #e6edf5; border-radius: 14px; padding: 14px; }
        .ft-seksi h3 { margin: 0 0 4px; font-size: 14px; font-weight: 800; color: #1e293b; }
        .ft-seksi .ket { margin: 0 0 12px; font-size: 11.5px; color: #64748b; font-weight: 600; }
        table.ft-tabel { width: 100%; border-collapse: collapse; min-width: 640px; }
        table.ft-tabel th, table.ft-tabel td { padding: 9px 10px; font-size: 12.5px; text-align: left; border-bottom: 1px solid #f1f5f9; }
        table.ft-tabel th { background: #f8fafc; font-size: 10.5px; text-transform: uppercase; letter-spacing: .05em; color: #64748b; }
        table.ft-tabel td.nama { font-weight: 700; color: #1e293b; }
        .ft-jalur { height: 8px; border-radius: 999px; background: #eef2f7; overflow: hidden; min-width: 80px; }
        .ft-isi { height: 100%; background: linear-gradient(90deg, #1f3a5f, #3b6ea5); border-radius: 999px; }
        .ft-bungkus { overflow-x: auto; }
        .ft-kosong { padding: 18px; text-align: center; color: #94a3b8; font-size: 12.5px; font-weight: 600; }
    </style>

    <div class="ft-cards">
        <div class="ft-card hijau"><b>{{ number_format($this->hasil['total'], 0, ',', '.') }}</b><span>Total suara</span></div>
        <div class="ft-card"><b>{{ $this->status === 'tutup' ? 'DITUTUP' : 'DIBUKA' }}</b><span>Status voting</span></div>
        <div class="ft-card"><b>{{ number_format($this->hasil['teratas']['suara'] ?? 0, 0, ',', '.') }}</b><span>Suara tertinggi</span></div>
        <div class="ft-card merah"><b>{{ $this->hasil['teratas']['nama'] ?? '—' }}</b><span>Penampilan teratas</span></div>
    </div>

    <div class="ft-bar">
        <button type="button" class="ft-tombol {{ $this->status === 'buka' ? 'aktif' : '' }}" wire:click="buka">▶ Buka voting</button>
        <button type="button" class="ft-tombol {{ $this->status === 'tutup' ? 'aktif' : '' }}" wire:click="tutup">⏸ Tutup voting</button>
        <button type="button" class="ft-tombol merah" wire:click="resetSuara"
                wire:confirm="Hapus SEMUA suara footing? Tindakan ini tidak bisa dibatalkan.">⟲ Reset suara</button>
        <a class="ft-tombol" href="{{ route('footing.index') }}" target="_blank" rel="noopener">Buka halaman footing →</a>
        <a class="ft-tombol" href="{{ route('footing.hasil') }}" target="_blank" rel="noopener">Buka papan hasil →</a>
    </div>

    <div class="ft-seksi">
        <h3>Perolehan suara</h3>
        <p class="ket">Urut dari suara terbanyak. Papan hasil menyegarkan sendiri setiap 8 detik.</p>

        @if($this->hasil['total'] === 0)
            <p class="ft-kosong">Belum ada suara masuk.</p>
        @else
            <div class="ft-bungkus">
                <table class="ft-tabel">
                    <thead>
                        <tr>
                            <th style="width:46px">Rank</th>
                            <th style="width:46px">No</th>
                            <th>Penampilan</th>
                            <th style="width:70px">Suara</th>
                            <th style="width:64px">%</th>
                            <th style="width:180px">Grafik</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($this->hasil['baris'] as $b)
                            <tr wire:key="ft-{{ $b['nomor'] }}">
                                <td>{{ $b['rank'] }}</td>
                                <td>{{ $b['nomor'] }}</td>
                                <td class="nama">{{ $b['nama'] }} @if($b['penutup'])<span style="font-size:10px;color:#92400e;background:#fef3c7;border-radius:999px;padding:1px 7px">PENUTUP</span>@endif</td>
                                <td>{{ number_format($b['suara'], 0, ',', '.') }}</td>
                                <td>{{ $b['persen'] }}%</td>
                                <td><div class="ft-jalur"><div class="ft-isi" style="width: {{ $b['suara'] > 0 ? max($b['persen'], 3) : 0 }}%"></div></div></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</x-filament-panels::page>
