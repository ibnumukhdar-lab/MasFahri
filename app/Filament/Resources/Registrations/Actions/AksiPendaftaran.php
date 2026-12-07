<?php

namespace App\Filament\Resources\Registrations\Actions;

use App\Filament\Resources\Registrations\RegistrationResource;
use App\Models\Registration;
use App\Models\SpmbGelombang;
use App\Models\SpmbJadwalTes;
use App\Support\HapusPendaftar;
use App\Support\PesanWa;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Livewire\Component;

/**
 * Aksi bersama halaman Pendaftaran SPMB (tabel, detail, kelengkapan):
 * kirim WhatsApp dengan pratinjau nomor+pesan, dan buka form edit data.
 */
class AksiPendaftaran
{
    /**
     * Popup "Kirim pesan WhatsApp": nomor tujuan & isi pesan tampil lebih dulu
     * dan boleh dibetulkan, supaya tautan wa.me tidak salah nomor/teks.
     */
    public static function kirimWa(string $nama = 'kirim_wa'): Action
    {
        return Action::make($nama)
            ->label('Kirim pesan WhatsApp')
            ->icon('heroicon-o-chat-bubble-left-right')
            ->color('success')
            ->modalHeading(fn (Registration $record): string => 'Kirim WhatsApp · '.$record->nomor)
            ->modalDescription('Periksa nomor tujuan dan isi pesan dulu. Keduanya bisa dibetulkan di sini sebelum dikirim.')
            ->modalWidth('2xl')
            ->modalSubmitActionLabel('Buka WhatsApp')
            ->fillForm(fn (Registration $record): array => [
                'nomor_tujuan' => PesanWa::normalisasi($record->whatsapp),
                'pesan' => PesanWa::pesanAksesLogin($record),
                'perbaiki_nomor' => false,
            ])
            ->schema([
                TextInput::make('nomor_tujuan')
                    ->label('Nomor tujuan WhatsApp')
                    ->required()
                    ->tel()
                    ->maxLength(20)
                    ->helperText('Tulis 08… atau 62…. Awalan 08 otomatis dibetulkan menjadi 628…')
                    ->rules([
                        fn (): \Closure => function (string $attribute, $value, \Closure $fail): void {
                            if (! PesanWa::valid((string) $value)) {
                                $fail('Nomor belum benar. Tulis 08… atau 62… (10–15 angka), contoh 6281234567890.');
                            }
                        },
                    ]),

                Textarea::make('pesan')
                    ->label('Isi pesan')
                    ->required()
                    ->rows(14)
                    ->helperText('Boleh diubah. Tautan masuk & kode akun sebaiknya tetap ada.'),

                Toggle::make('perbaiki_nomor')
                    ->label('Simpan nomor ini ke data pendaftar')
                    ->helperText('Centang hanya bila nomor sebelumnya salah. Nomor ini juga menjadi kata sandi Area Pendaftar — beri tahu pendaftar setelah diubah.'),
            ])
            ->action(function (array $data, Registration $record, Component $livewire): void {
                $nomor = PesanWa::normalisasi($data['nomor_tujuan'] ?? '');

                if (! PesanWa::valid($nomor)) {
                    // Penjaga terakhir (validasi form di atas yang menampilkannya ke panitia).
                    Notification::make()
                        ->title('Nomor tujuan belum benar')
                        ->body('Nomor harus 10–15 angka dan diawali 62, contoh 6281234567890.')
                        ->danger()
                        ->send();

                    return;
                }

                if (($data['perbaiki_nomor'] ?? false) && $nomor !== PesanWa::normalisasi($record->whatsapp)) {
                    $record->update(['whatsapp' => $nomor]);
                }

                $tautan = PesanWa::tautan($nomor, (string) ($data['pesan'] ?? ''));

                try {
                    $livewire->js('window.open('.json_encode($tautan).', "_blank")');
                } catch (\Throwable $e) {
                    // Bila JS panel tidak tersedia, beri tautan manual.
                    Notification::make()
                        ->title('Buka WhatsApp secara manual')
                        ->body($tautan)
                        ->persistent()
                        ->warning()
                        ->send();

                    return;
                }

                Notification::make()
                    ->title('WhatsApp dibuka')
                    ->body('Pesan untuk '.$nomor.' sudah disiapkan. Tekan Kirim di WhatsApp setelah diperiksa.')
                    ->success()
                    ->send();
            });
    }

    /** Buka form edit data pendaftar (panitia membantu yang gagap teknologi). */
    public static function editData(string $nama = 'edit_data'): Action
    {
        return Action::make($nama)
            ->label('Edit data pendaftar')
            ->icon('heroicon-o-pencil-square')
            ->color('gray')
            ->url(fn (Registration $record): string => RegistrationResource::getUrl('edit', ['record' => $record]));
    }

    /** Buka halaman cek kelengkapan formulir. */
    public static function kelengkapan(string $nama = 'kelengkapan'): Action
    {
        return Action::make($nama)
            ->label('Cek kelengkapan data')
            ->icon('heroicon-o-clipboard-document-check')
            ->color('gray')
            ->url(fn (Registration $record): string => RegistrationResource::getUrl('kelengkapan', ['record' => $record]));
    }

    /**
     * Tetapkan HARI TES seorang peserta (setelah ia masuk daftar tes).
     *
     * Kosong = otomatis mengikuti hari tes akademik terdekat. Bila hari yang
     * dipilih milik gelombang lain, gelombang pendaftar ikut dipindahkan supaya
     * paket CBT & kartu tes tetap konsisten.
     */
    public static function tetapkanHari(string $nama = 'tetapkan_hari'): Action
    {
        return Action::make($nama)
            ->label('Tetapkan hari tes')
            ->icon('heroicon-o-calendar-days')
            ->color('primary')
            ->visible(fn (Registration $record): bool => in_array($record->status, ['tes', 'diterima'], true))
            ->fillForm(fn (Registration $record): array => ['jadwal_tes_id' => $record->jadwal_tes_id])
            ->modalHeading(fn (Registration $record): string => 'Hari tes · '.$record->nomor)
            ->modalDescription('Pilih hari tes untuk peserta ini. Kosongkan agar otomatis mengikuti hari tes akademik terdekat.')
            ->schema([
                Select::make('jadwal_tes_id')
                    ->label('Hari tes')
                    ->options(fn (Registration $record): array => self::pilihanHariTes($record))
                    ->placeholder('Otomatis — hari tes akademik terdekat')
                    ->native(false)
                    ->helperText('Hari tes dari gelombang lain akan memindahkan gelombang pendaftar. Paket CBT mengikuti hari yang dipilih.'),
            ])
            ->action(function (Registration $record, array $data): void {
                $jadwal = filled($data['jadwal_tes_id'] ?? null) ? SpmbJadwalTes::find($data['jadwal_tes_id']) : null;

                $ubah = ['jadwal_tes_id' => $jadwal?->id];

                if ($jadwal && $jadwal->gelombang_id && (int) $record->gelombang_id !== (int) $jadwal->gelombang_id) {
                    $ubah['gelombang_id'] = $jadwal->gelombang_id;
                }

                $record->update($ubah);

                Notification::make()
                    ->title($jadwal ? 'Hari tes ditetapkan' : 'Hari tes kembali otomatis')
                    ->body($jadwal
                        ? $record->nomor.' · '.$jadwal->waktu_label.($ubah['gelombang_id'] ?? null ? ' (gelombang ikut dipindahkan)' : '')
                        : $record->nomor.' mengikuti hari tes akademik terdekat.')
                    ->success()
                    ->send();
            });
    }

    /**
     * Pilihan hari tes untuk satu pendaftar: satu opsi per TANGGAL, memakai baris
     * tahapan akademik sebagai wakil hari itu. Hari dari gelombang lain ikut
     * ditawarkan (diberi nama gelombangnya).
     *
     * @return array<int, string>
     */
    public static function pilihanHariTes(Registration $record): array
    {
        $gelombang = $record->gelombangEfektif();
        $tahun = $record->tahun_ajaran ?? $gelombang?->tahun_ajaran;

        $jadwal = SpmbJadwalTes::query()
            ->where('aktif', true)
            ->whereHas('gelombang', fn ($q) => $q->where('tahun_ajaran', $tahun))
            ->with('gelombang')
            ->orderBy('tanggal')
            ->get();

        $opsi = [];

        foreach ($jadwal->groupBy(fn (SpmbJadwalTes $j): string => $j->gelombang_id.'|'.($j->tanggal?->toDateString() ?? 'x')) as $baris) {
            $akademik = $baris->firstWhere('jenis', 'akademik') ?? $baris->first();
            $tanggal = $akademik->tanggal;

            $label = ($tanggal?->locale('id')->translatedFormat('l, j F Y') ?? 'Tanggal menyusul')
                .' · '.$baris->count().' tahapan';

            if ((int) $baris->first()->gelombang_id !== (int) $record->gelombang_id) {
                $label .= ' · '.($baris->first()->gelombang?->nama ?? 'gelombang lain');
            }

            $opsi[$akademik->id] = $label;
        }

        return $opsi;
    }

    /**
     * Jalan pintas untuk wali yang gagap teknologi: panitia langsung membuka form
     * isian formulir (26 kolom + pas foto) dan boleh MENYERAHKANNYA atas nama wali.
     * Hanya tampil selama formulir belum diserahkan.
     */
    public static function lengkapiData(string $nama = 'lengkapi_data'): Action
    {
        return Action::make($nama)
            ->label('Isi / lengkapi data siswa')
            ->icon('heroicon-o-pencil-square')
            ->color('warning')
            ->tooltip('Bantu wali yang tidak bisa mengisi sendiri: isi formulirnya, lalu tekan "Simpan & serahkan" — pendaftar langsung masuk Tahap tes')
            ->visible(fn (Registration $record): bool => ! $record->formulir?->terkirim_pada)
            ->url(fn (Registration $record): string => RegistrationResource::getUrl('kelengkapan', ['record' => $record]).'#ubah-formulir');
    }

    /**
     * Hapus data pendaftar (isian ganda / spam).
     *
     * Nomor pendaftaran wajib diketik ulang sebagai konfirmasi supaya tidak salah
     * hapus. Seluruh data + berkas media dihapus, tetapi arsip JSON disimpan di
     * server (storage/app/hapus-pendaftar) agar masih bisa dipulihkan.
     */
    public static function hapus(string $nama = 'hapus_pendaftar'): Action
    {
        return Action::make($nama)
            ->label('Hapus data pendaftar')
            ->icon('heroicon-o-trash')
            ->color('danger')
            ->modalHeading(fn (Registration $record): string => 'Hapus data '.$record->nomor)
            ->modalDescription(fn (Registration $record): string => 'Gunakan untuk isian ganda/spam — bukan untuk pendaftar sungguhan '
                .'(yang tidak lolos cukup diubah statusnya menjadi "Tidak diterima"). '
                .'Data '.$record->nama_siswa.' beserta formulir, biodata, hasil tes, pas foto, dan bukti transfer akan dihapus dari daftar.')
            ->modalSubmitActionLabel('Ya, hapus data')
            ->schema([
                TextInput::make('konfirmasi')
                    ->label('Ketik nomor pendaftaran untuk konfirmasi')
                    ->placeholder('SPMB-2027-0001')
                    ->required()
                    ->rules([
                        fn (Registration $record): \Closure => function (string $attribute, $value, \Closure $fail) use ($record): void {
                            if (strtoupper(trim((string) $value)) !== strtoupper((string) $record->nomor)) {
                                $fail('Nomor tidak sama. Ketik '.$record->nomor.' untuk mengonfirmasi penghapusan.');
                            }
                        },
                    ])
                    ->helperText('Nomor harus sama persis — pengaman agar tidak salah hapus.'),
            ])
            ->action(function (Registration $record, array $data, Component $livewire): void {
                // Validasi nomor ada di aturan field ('konfirmasi') supaya galatnya
                // tampil di dalam modal; ini hanya penjaga terakhir.
                if (strtoupper(trim((string) ($data['konfirmasi'] ?? ''))) !== strtoupper($record->nomor)) {
                    return;
                }

                $nomor = $record->nomor;
                $nama = $record->nama_siswa;
                $arsip = HapusPendaftar::hapus($record, auth()->id(), auth()->user()?->name);

                Notification::make()
                    ->title('Data '.$nomor.' dihapus')
                    ->body($nama.' sudah hilang dari daftar pendaftar (tidak dihitung sebagai ditolak). Cadangan data: storage/app/private/'.$arsip)
                    ->success()
                    ->persistent()
                    ->send();

                // Di halaman detail record sudah tidak ada → kembali ke daftar.
                if ($livewire instanceof \Filament\Resources\Pages\ViewRecord) {
                    $livewire->redirect(RegistrationResource::getUrl('index'));
                }
            });
    }
}
