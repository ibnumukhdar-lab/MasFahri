<x-filament-panels::page>
    <style>
        .ik-cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 10px; margin-bottom: 16px; }
        .ik-card { background: #fff; border: 1px solid #e6edf5; border-radius: 14px; padding: 12px 14px; }
        .ik-card b { display: block; font-size: 24px; font-weight: 800; color: #1f3a5f; line-height: 1.15; }
        .ik-card span { display: block; margin-top: 2px; font-size: 10.5px; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; color: #64748b; }
        .ik-card.hijau { background: #f0fdf4; border-color: #bbf7d0; }
        .ik-card.hijau b { color: #15803d; }
        .ik-card.merah { background: #fff1f2; border-color: #fecdd3; }
        .ik-card.merah b { color: #9f1239; }
        .ik-card.ingat { background: #fffbeb; border-color: #fcd34d; }
        .ik-card.ingat b { color: #92400e; }

        .ik-bar { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; margin-bottom: 16px; }
        .ik-cip { border: 1px solid #cbd5e1; background: #fff; color: #334155; border-radius: 999px; padding: 7px 13px; font-size: 12px; font-weight: 700; cursor: pointer; }
        .ik-cip.aktif { background: #1f3a5f; border-color: #1f3a5f; color: #fff; }
        .ik-cari { flex: 1 1 220px; min-width: 180px; border: 1px solid #cbd5e1; border-radius: 10px; padding: 8px 11px; font-size: 13px; }
        .ik-tombol { display: inline-flex; align-items: center; gap: 6px; border-radius: 10px; padding: 8px 13px; font-size: 12.5px; font-weight: 800; text-decoration: none; border: 1px solid #cbd5e1; background: #fff; color: #334155; }
        .ik-tombol.utama { background: #1f3a5f; border-color: #1f3a5f; color: #fff; }

        .ik-seksi { background: #fff; border: 1px solid #e6edf5; border-radius: 14px; padding: 14px; margin-bottom: 14px; }
        .ik-seksi h3 { margin: 0 0 4px; font-size: 14px; font-weight: 800; color: #1e293b; }
        .ik-seksi .ket { margin: 0 0 10px; font-size: 11.5px; font-weight: 600; color: #64748b; }
        .ik-bungkus { overflow-x: auto; }
        table.ik-tabel { width: 100%; border-collapse: collapse; min-width: 720px; }
        table.ik-tabel th, table.ik-tabel td { padding: 9px 10px; text-align: left; font-size: 12.5px; color: #334155; border-bottom: 1px solid #f1f5f9; vertical-align: top; }
        table.ik-tabel th { background: #f8fafc; font-size: 10.5px; text-transform: uppercase; letter-spacing: .05em; color: #64748b; border-bottom: 1px solid #e2e8f0; }
        table.ik-tabel td.nama { font-weight: 700; color: #1e293b; }
        table.ik-tabel td.pesan { max-width: 280px; color: #475569; }
        .ik-unit { display: inline-block; padding: 2px 8px; border-radius: 999px; background: #eef2ff; color: #3730a3; font-size: 11px; font-weight: 800; white-space: nowrap; }
        .ik-kosong { padding: 18px; text-align: center; color: #94a3b8; font-size: 12.5px; font-weight: 600; }
        .ik-total { margin-top: 8px; font-size: 12px; font-weight: 700; color: #334155; }
        @media (max-width: 767px) {
            .ik-card b { font-size: 20px; }
            table.ik-tabel { min-width: 620px; }
        }
    </style>

    <div class="ik-cards">
        <div class="ik-card"><b>{{ number_format($this->ringkas['diundang'], 0, ',', '.') }}</b><span>Diundang (tautan aktif)</span></div>
        <div class="ik-card"><b>{{ number_format($this->ringkas['konfirmasi'], 0, ',', '.') }}</b><span>Konfirmasi masuk</span></div>
        <div class="ik-card hijau"><b>{{ number_format($this->ringkas['hadir_orang'], 0, ',', '.') }}</b><span>Orang siap hadir</span></div>
        <div class="ik-card merah"><b>{{ number_format($this->ringkas['tidak_baris'], 0, ',', '.') }}</b><span>Tidak hadir</span></div>
        <div class="ik-card ingat"><b>{{ number_format($this->ringkas['belum'], 0, ',', '.') }}</b><span>Belum menjawab (pribadi)</span></div>
    </div>

    <div class="ik-bar">
        <button type="button" class="ik-cip {{ $kategori === '' ? 'aktif' : '' }}" wire:click="pilihKategori('')">Semua</button>
        <button type="button" class="ik-cip {{ $kategori === 'guru' ? 'aktif' : '' }}" wire:click="pilihKategori('guru')">Guru / Pegawai</button>
        <button type="button" class="ik-cip {{ $kategori === 'orang_tua' ? 'aktif' : '' }}" wire:click="pilihKategori('orang_tua')">Orang Tua / Wali</button>
        <button type="button" class="ik-cip {{ $kategori === 'tamu' ? 'aktif' : '' }}" wire:click="pilihKategori('tamu')">Tamu Undangan</button>
        <button type="button" class="ik-cip {{ $kategori === 'alumni' ? 'aktif' : '' }}" wire:click="pilihKategori('alumni')">Alumni</button>

        <input type="search" class="ik-cari" placeholder="Cari nama, unit, atau pesan…" wire:model.live.debounce.400ms="cari">

        <a class="ik-tombol" href="{{ route('undangan.ikhtisar.ekspor', ['kategori' => $kategori]) }}">⬇ CSV</a>
        <a class="ik-tombol utama" href="{{ route('undangan.ikhtisar.cetak', ['kategori' => $kategori]) }}" target="_blank" rel="noopener">🖨 Cetak</a>
    </div>

    {{-- ================= SIAP HADIR ================= --}}
    <div class="ik-seksi">
        <h3>Siap hadir</h3>
        <p class="ket">{{ $this->hadir->count() }} konfirmasi · {{ number_format($this->hadir->sum('jumlah_hadir'), 0, ',', '.') }} orang</p>

        @if($this->hadir->isEmpty())
            <p class="ik-kosong">Belum ada yang mengonfirmasi hadir.</p>
        @else
            <div class="ik-bungkus">
                <table class="ik-tabel">
                    <thead>
                        <tr>
                            <th style="width:40px">No</th>
                            <th>Nama</th>
                            <th style="width:120px">Unit</th>
                            <th style="width:110px">Undangan</th>
                            <th style="width:80px">Jumlah</th>
                            <th style="width:130px">Waktu</th>
                            <th>Pesan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($this->hadir as $i => $k)
                            <tr wire:key="hadir-{{ $k->id }}">
                                <td>{{ $i + 1 }}</td>
                                <td class="nama">{{ $k->nama }}</td>
                                <td>@if($k->unit)<span class="ik-unit">{{ $k->unit }}</span>@else — @endif</td>
                                <td>{{ $k->undangan->nama_tamu ?? '—' }}</td>
                                <td>{{ $k->jumlah_hadir ?? 1 }} orang</td>
                                <td>{{ $k->updated_at?->format('d/m H:i') }}</td>
                                <td class="pesan">{{ $k->pesan ?: '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="ik-total">Total siap hadir: {{ number_format($this->hadir->sum('jumlah_hadir'), 0, ',', '.') }} orang dari {{ $this->hadir->count() }} konfirmasi.</p>
        @endif
    </div>

    {{-- ================= TIDAK HADIR ================= --}}
    <div class="ik-seksi">
        <h3>Tidak hadir</h3>
        <p class="ket">{{ $this->tidak->count() }} konfirmasi</p>

        @if($this->tidak->isEmpty())
            <p class="ik-kosong">Belum ada yang menyatakan tidak hadir.</p>
        @else
            <div class="ik-bungkus">
                <table class="ik-tabel">
                    <thead>
                        <tr>
                            <th style="width:40px">No</th>
                            <th>Nama</th>
                            <th style="width:120px">Unit</th>
                            <th style="width:130px">Undangan</th>
                            <th style="width:130px">Waktu</th>
                            <th>Alasan / pesan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($this->tidak as $i => $k)
                            <tr wire:key="tidak-{{ $k->id }}">
                                <td>{{ $i + 1 }}</td>
                                <td class="nama">{{ $k->nama }}</td>
                                <td>@if($k->unit)<span class="ik-unit">{{ $k->unit }}</span>@else — @endif</td>
                                <td>{{ $k->undangan->nama_tamu ?? '—' }}</td>
                                <td>{{ $k->updated_at?->format('d/m H:i') }}</td>
                                <td class="pesan">{{ $k->pesan ?: '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{-- ================= BELUM MENJAWAB ================= --}}
    <div class="ik-seksi">
        <h3>Belum menjawab (undangan pribadi)</h3>
        <p class="ket">Tautan guru/pegawai tidak dihitung di sini karena dipakai banyak orang.</p>

        @if($this->belum->isEmpty())
            <p class="ik-kosong">Semua undangan pribadi sudah dijawab.</p>
        @else
            <div class="ik-bungkus">
                <table class="ik-tabel">
                    <thead>
                        <tr>
                            <th style="width:40px">No</th>
                            <th>Nama tamu</th>
                            <th style="width:140px">Kategori</th>
                            <th>Keterangan</th>
                            <th style="width:130px">Tautan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($this->belum as $i => $u)
                            <tr wire:key="belum-{{ $u->id }}">
                                <td>{{ $i + 1 }}</td>
                                <td class="nama">{{ $u->nama_tamu }}</td>
                                <td>{{ \App\Models\Undangan::KATEGORI[$u->kategori] ?? '—' }}</td>
                                <td>{{ $u->keterangan ?: '—' }}</td>
                                <td><a href="{{ $u->tautan }}" target="_blank" rel="noopener" style="color:#1f3a5f;font-weight:700;text-decoration:none">buka →</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</x-filament-panels::page>
