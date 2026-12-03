<?php

namespace App\Http\Controllers;

use App\Models\ReuniKonfirmasi;
use App\Support\PesanWa;
use App\Models\Setting;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Konfirmasi kehadiran Reuni Alumni SMA IT Arafah — Palangka Raya
 * bersama Mau'izhah Hasanah (Rabu, 9 Desember 2026, ba'da Isya).
 *
 * Publik: /reuni-alumni (form nama + nomor WhatsApp) → kartu konfirmasi.
 * Panitia: daftar konfirmasi di panel /kelola/reuni-alumni.
 */
class ReuniAlumniController extends Controller
{
    /** Tahun lulus yang bisa dipilih (SMA IT Arafah angkatan awal 2016). */
    public const ANGKATAN = ['2016', '2017', '2018', '2019', '2020', '2021', '2022', '2023', '2024', '2025', '2026'];

    public function index()
    {
        return view('reuni-alumni', [
            'angkatan' => self::ANGKATAN,
            'jumlahKonfirmasi' => ReuniKonfirmasi::count(),
            'waAdmin' => Setting::ambil('wa_admin', '6285356002524'),
        ]);
    }

    public function simpan(Request $request)
    {
        // Honeypot: bot mengisi kolom tersembunyi "website".
        if (filled($request->input('website'))) {
            return redirect()->route('reuni.index');
        }

        $data = $request->validate([
            'nama' => ['required', 'string', 'min:3', 'max:120'],
            'whatsapp' => ['required', 'string', 'max:25'],
            'angkatan' => ['nullable', 'string', 'in:'.implode(',', self::ANGKATAN)],
            'jumlah_orang' => ['nullable', 'integer', 'min:1', 'max:10'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ], [
            'required' => ':attribute wajib diisi.',
            'nama.min' => 'Nama terlalu pendek — tulis nama lengkap.',
            'angkatan.in' => 'Tahun lulus tidak dikenal.',
            'jumlah_orang.min' => 'Jumlah orang minimal 1.',
            'jumlah_orang.max' => 'Jumlah orang maksimal 10.',
        ], [
            'nama' => 'Nama lengkap',
            'whatsapp' => 'Nomor WhatsApp',
            'angkatan' => 'Tahun lulus',
            'jumlah_orang' => 'Jumlah orang',
            'catatan' => 'Catatan',
        ]);

        if (! PesanWa::valid($data['whatsapp'])) {
            return back()
                ->withErrors(['whatsapp' => 'Nomor WhatsApp tidak valid — tulis 08xx atau 628xx (9–15 angka).'])
                ->withInput();
        }

        $wa = PesanWa::normalisasi($data['whatsapp']);

        // Satu nomor = satu konfirmasi; konfirmasi ulang memperbarui data.
        $konfirmasi = ReuniKonfirmasi::firstOrNew(['whatsapp' => $wa]);

        $konfirmasi->fill([
            'nama' => trim($data['nama']),
            'angkatan' => $data['angkatan'] ?? null,
            'jumlah_orang' => $data['jumlah_orang'] ?? 1,
            'catatan' => $data['catatan'] ?? null,
            'ip' => $request->ip(),
        ]);

        $konfirmasi->kode = $konfirmasi->kode ?: ReuniKonfirmasi::kodeBaru();
        $konfirmasi->save();

        return redirect()->route('reuni.kartu', ['kode' => $konfirmasi->kode]);
    }

    /** Kartu konfirmasi (bisa dicetak/disimpan alumni). */
    public function kartu(string $kode)
    {
        $konfirmasi = ReuniKonfirmasi::where('kode', strtoupper($kode))->firstOrFail();

        return view('reuni-alumni-kartu', [
            'k' => $konfirmasi,
            'waAdmin' => Setting::ambil('wa_admin', '6285356002524'),
        ]);
    }

    /** Unduh undangan ke kalender HP (.ics). */
    public function kalender(string $kode)
    {
        $konfirmasi = ReuniKonfirmasi::where('kode', strtoupper($kode))->firstOrFail();

        // Rabu, 9 Desember 2026, ba'da Isya (± 19.30 WITA) selama 2,5 jam.
        $mulai = Carbon::create(2026, 12, 9, 19, 30, 0, 'Asia/Makassar');
        $selesai = $mulai->copy()->addMinutes(150);

        $baris = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//SMA IT Arafah//Reuni Alumni//ID',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'BEGIN:VEVENT',
            'UID:'.strtolower($konfirmasi->kode).'@smaitarafah.sch.id',
            'DTSTAMP:'.now()->utc()->format('Ymd\THis\Z'),
            'DTSTART;TZID=Asia/Makassar:'.$mulai->format('Ymd\THis'),
            'DTEND;TZID=Asia/Makassar:'.$selesai->format('Ymd\THis'),
            'SUMMARY:Reuni Alumni SMA IT Arafah - Palangka Raya',
            "DESCRIPTION:Mau'izhah Hasanah bersama Syekh Dr. Ahmad Hasan (Universitas Al-Azhar\\, Mesir)\\, penerjemah Ustadz M. Daniel Syatta. Konfirmasi: ".$konfirmasi->kode,
            'LOCATION:Palangka Raya (lokasi menyusul\\, sesuai kesepakatan alumni)',
            'BEGIN:VALARM',
            'TRIGGER:-P1D',
            'ACTION:DISPLAY',
            'DESCRIPTION:Pengingat Reuni Alumni SMA IT Arafah besok malam',
            'END:VALARM',
            'END:VEVENT',
            'END:VCALENDAR',
        ];

        return response(implode("\r\n", $baris)."\r\n", 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="reuni-alumni-arafah.ics"',
        ]);
    }

    /** Unduh CSV konfirmasi untuk panitia (dari panel). */
    public function csv()
    {
        $this->siapkan();

        $namaBerkas = 'konfirmasi-reuni-alumni-'.now()->format('Ymd-Hi').'.csv';

        return response()->streamDownload(function () {
            $keluaran = fopen('php://output', 'w');
            fwrite($keluaran, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
            fputcsv($keluaran, ['Kode', 'Nama', 'Nomor WhatsApp', 'Tahun lulus', 'Jumlah orang', 'Hadir pada', 'Catatan', 'Dikonfirmasi pada']);

            ReuniKonfirmasi::orderBy('nama')->chunk(200, function ($baris) use ($keluaran) {
                foreach ($baris as $b) {
                    fputcsv($keluaran, [
                        $b->kode,
                        $b->nama,
                        $b->whatsapp,
                        $b->angkatan,
                        $b->jumlah_orang,
                        $b->hadir_pada?->format('d/m/Y H:i'),
                        $b->catatan,
                        $b->created_at?->format('d/m/Y H:i'),
                    ]);
                }
            });

            fclose($keluaran);
        }, $namaBerkas, ['Content-Type' => 'text/csv; charset=utf-8']);
    }

    /** Hanya pengguna panel /kelola (panitia SPMB / pengelola penuh). */
    private function siapkan(): void
    {
        $user = auth()->user();

        abort_unless($user && $user->canAccessPanel(Filament::getPanel('kelola')), 403);
    }
}
