<?php

namespace App\Filament\Resources\Registrations\Tables;

use App\Filament\Resources\Registrations\RegistrationResource;
use App\Filament\Resources\Registrations\Schemas\RegistrationForm;
use App\Filament\Resources\Registrations\Schemas\RegistrationInfolist;
use App\Models\Registration;
use App\Models\SpmbGelombang;
use App\Models\SpmbJadwalTes;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\ActionGroup;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Collection;
use Livewire\Component;

class RegistrationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('nomor')
                    ->label('Nomor')
                    ->searchable()
                    ->sortable()
                    ->copyable(),

                TextColumn::make('nama_siswa')
                    ->label('Nama siswa')
                    ->searchable()
                    ->wrap(),

                TextColumn::make('nama_wali')
                    ->label('Nama wali')
                    ->searchable()
                    ->toggleable(),

                TextColumn::make('whatsapp')
                    ->label('WhatsApp')
                    ->searchable()
                    ->copyable(),

                TextColumn::make('minat_program')
                    ->label('Jalur pendaftaran')
                    ->toggleable(),

                TextColumn::make('tahun_ajaran')
                    ->label('Tahun ajaran')
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('gelombang.nama')
                    ->label('Gelombang')
                    ->placeholder('— belum ditetapkan')
                    ->badge()
                    ->color('gray')
                    ->sortable(),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => Registration::STATUS[$state] ?? (string) $state)
                    ->color(fn (?string $state): string => RegistrationInfolist::warnaStatus($state)),

                TextColumn::make('kelengkapan')
                    ->label('Kelengkapan formulir')
                    ->badge()
                    ->state(function (Registration $record): ?string {
                        $sudahTahapFormulir = in_array($record->status, ['lengkapi_formulir', 'tes', 'diterima', 'ditolak'], true);

                        if (! $record->formulir && ! $sudahTahapFormulir) {
                            return null;
                        }

                        $k = \App\Support\KelengkapanFormulir::ringkas($record->formulir);

                        if (! $record->formulir) {
                            return '0/'.$k['total'].' · 0%';
                        }

                        return $k['isi'].'/'.$k['total'].' · '.$k['persen'].'%';
                    })
                    ->color(function (?string $state): string {
                        preg_match('/(\d+)%/', (string) $state, $m);
                        $persen = (int) ($m[1] ?? 0);

                        return $persen >= 100 ? 'success' : ($persen >= 50 ? 'warning' : 'danger');
                    })
                    ->tooltip('Klik untuk memeriksa isian mana yang masih kosong')
                    ->url(fn (Registration $record): string => RegistrationResource::getUrl('kelengkapan', ['record' => $record]))
                    ->toggleable(),

                TextColumn::make('status_tes')
                    ->label('Status tes')
                    ->badge()
                    ->state(fn (Registration $record): string => $record->status_tes)
                    ->color(fn (string $state): string => match (true) {
                        str_contains($state, 'Terlewat') => 'danger',
                        str_starts_with($state, 'Tes susulan') => 'warning',
                        str_contains($state, 'selesai') => 'success',
                        str_contains($state, 'hari ini') => 'info',
                        default => 'gray',
                    })
                    ->toggleable(),

                TextColumn::make('hari_tes_label')
                    ->label('Hari tes')
                    ->state(fn (Registration $record): ?string => $record->hari_tes_label)
                    ->badge()
                    ->color(fn (?string $state): string => $state === null
                        ? 'gray'
                        : (str_contains($state, 'ditetapkan') ? 'success' : 'gray'))
                    ->placeholder('—')
                    ->tooltip('Hari tes yang ditetapkan panitia, atau otomatis hari akademik terdekat')
                    ->toggleable(),

                TextColumn::make('created_at')
                    ->label('Masuk')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('gelombang_id')
                    ->label('Gelombang')
                    ->relationship('gelombang', 'nama')
                    ->placeholder('Semua gelombang'),

                SelectFilter::make('status')
                    ->label('Status')
                    ->options(Registration::STATUS),

                SelectFilter::make('tahun_ajaran')
                    ->label('Tahun ajaran')
                    ->options(fn (): array => Registration::query()
                        ->whereNotNull('tahun_ajaran')
                        ->distinct()
                        ->orderByDesc('tahun_ajaran')
                        ->pluck('tahun_ajaran', 'tahun_ajaran')
                        ->all()),
            ])
            ->recordActions([
                ViewAction::make()
                    ->label('Lihat'),

                Action::make('kartu_peserta')
                    ->label('Cetak kartu peserta')
                    ->icon('heroicon-o-printer')
                    ->color('gray')
                    ->tooltip('Buka kartu tes siap cetak — untuk pendaftar yang tidak bisa mencetak sendiri atau lupa membawa kartunya')
                    ->url(fn (Registration $record): string => route('kartu-peserta.cetak', $record))
                    ->openUrlInNewTab(),

                ActionGroup::make([
                    \App\Filament\Resources\Registrations\Actions\AksiPendaftaran::tetapkanHari(),

                    Action::make('tetapkan_gelombang')
                        ->label('Tetapkan gelombang')
                        ->icon('heroicon-o-calendar-days')
                        ->fillForm(fn (Registration $record): array => ['gelombang_id' => $record->gelombang_id])
                        ->schema([
                            Select::make('gelombang_id')
                                ->label('Gelombang SPMB')
                                ->options(fn (): array => self::pilihanGelombang())
                                ->required()
                                ->native(false)
                                ->helperText('Gelombang menentukan jadwal hari tes & paket soal yang muncul di halaman tes pendaftar.'),
                        ])
                        ->modalHeading(fn (Registration $record): string => 'Tetapkan gelombang · '.$record->nomor)
                        ->action(function (Registration $record, array $data): void {
                            $record->update(['gelombang_id' => $data['gelombang_id']]);
                            $gel = SpmbGelombang::find($data['gelombang_id']);

                            Notification::make()
                                ->title('Gelombang ditetapkan')
                                ->body($record->nomor.' → '.($gel?->nama ?? '-').'. Kartu tes & jadwal tes mengikuti gelombang ini.')
                                ->success()
                                ->send();
                        }),

                    Action::make('keputusan_terlewat')
                        ->label('Keputusan tes terlewat')
                        ->icon('heroicon-o-exclamation-triangle')
                        ->color('warning')
                        ->visible(fn (Registration $record): bool => $record->terlewatHariTes() !== null)
                        ->modalHeading(fn (Registration $record): string => 'Keputusan tes terlewat · '.$record->nomor)
                        ->modalDescription(fn (Registration $record): string => 'Belum menuntaskan paket tes pada '
                            .($record->terlewatHariTes()?->tanggal?->locale('id')->translatedFormat('l, j F Y') ?? '-')
                            .'. Tentukan apakah pendaftar diikutkan pada tes berikutnya.')
                        ->fillForm(fn (Registration $record): array => [
                            'keputusan_terlewat' => $record->keputusan_terlewat ?? 'ikut_berikutnya',
                            'tes_ikut_jadwal_id' => $record->tes_ikut_jadwal_id ?? $record->jadwalTesBerikut()?->id,
                            'pesan_admin' => $record->pesan_admin,
                        ])
                        ->schema([
                            Select::make('keputusan_terlewat')
                                ->label('Keputusan panitia')
                                ->options(Registration::KEPUTUSAN_TERLEWAT)
                                ->required()
                                ->live()
                                ->native(false),

                            Select::make('tes_ikut_jadwal_id')
                                ->label('Jadwal tes susulan')
                                ->options(fn (): array => self::pilihanJadwalTes())
                                ->required(fn (Get $get): bool => $get('keputusan_terlewat') === 'ikut_berikutnya')
                                ->visible(fn (Get $get): bool => $get('keputusan_terlewat') === 'ikut_berikutnya')
                                ->native(false)
                                ->helperText('Tes dibuka pada HARI jadwal ini. Bila jadwalnya milik gelombang lain, gelombang pendaftar ikut dipindahkan.'),

                            Textarea::make('pesan_admin')
                                ->label('Pesan untuk pendaftar (opsional)')
                                ->rows(3)
                                ->maxLength(1000),
                        ])
                        ->action(function (Registration $record, array $data): void {
                            $ikut = $data['keputusan_terlewat'] === 'ikut_berikutnya';
                            $jadwal = $ikut ? SpmbJadwalTes::find($data['tes_ikut_jadwal_id'] ?? null) : null;

                            $ubah = [
                                'keputusan_terlewat' => $data['keputusan_terlewat'],
                                'tes_ikut_jadwal_id' => $jadwal?->id,
                                'keputusan_pada' => now(),
                                'keputusan_oleh' => auth()->user()?->name,
                            ];

                            if (filled($data['pesan_admin'] ?? null)) {
                                $ubah['pesan_admin'] = $data['pesan_admin'];
                            }

                            // Integrasi: jadwal susulan dari gelombang lain -> pindahkan gelombangnya
                            // supaya paket, kartu tes, dan progres memakai jadwal yang sama.
                            if ($jadwal && $jadwal->gelombang_id && (int) $record->gelombang_id !== (int) $jadwal->gelombang_id) {
                                $ubah['gelombang_id'] = $jadwal->gelombang_id;
                            }

                            $record->update($ubah);

                            $notif = Notification::make()
                                ->title($ikut ? 'Diikutkan ke tes berikutnya' : 'Tidak diikutkan')
                                ->body($ikut
                                    ? $record->nomor.' -> tes susulan '.($jadwal?->waktu_label ?? '-').'. Paket tes terbuka pada hari itu.'
                                    : $record->nomor.' tidak diikutkan pada tahap tes.');

                            $ikut ? $notif->success() : $notif->warning();
                            $notif->send();
                        }),

                    \App\Filament\Resources\Registrations\Actions\AksiPendaftaran::kirimWa(),

                    \App\Filament\Resources\Registrations\Actions\AksiPendaftaran::lengkapiData(),

                    \App\Filament\Resources\Registrations\Actions\AksiPendaftaran::editData(),

                    \App\Filament\Resources\Registrations\Actions\AksiPendaftaran::kelengkapan(),

                    Action::make('ubah_status')
                        ->label('Ubah status & pesan')
                        ->icon('heroicon-o-arrow-path-rounded-square')
                        ->fillForm(fn (Registration $record): array => [
                            'status' => $record->status,
                            'pesan_admin' => $record->pesan_admin,
                        ])
                        ->schema(RegistrationForm::statusSchema())
                        ->action(function (Registration $record, array $data): void {
                            // Jangan izinkan lompat ke Tahap tes sebelum formulir diserahkan:
                            // formulir-lah yang menjadi sumber data resmi pendaftar.
                            if ($data['status'] === 'tes'
                                && ! $record->formulir()->whereNotNull('terkirim_pada')->exists()) {
                                Notification::make()
                                    ->title('Formulir belum diserahkan')
                                    ->body('Status TIDAK diubah. Minta pendaftar menyerahkan formulir dulu; status akan berpindah otomatis ke Tahap tes.')
                                    ->warning()
                                    ->send();

                                return;
                            }

                            $record->update([
                                'status' => $data['status'],
                                'pesan_admin' => $data['pesan_admin'] ?? null,
                            ]);

                            // Tahap tes: terbitkan kode tes untuk kartu tes & gerbang CBT.
                            if ($data['status'] === 'tes') {
                                $record->pastikanKodeTes();
                            }

                            Notification::make()
                                ->title('Status diperbarui')
                                ->body($record->nomor . ' → ' . (Registration::STATUS[$data['status']] ?? $data['status']))
                                ->success()
                                ->send();
                        }),

                    Action::make('kirim_akses_wa')
                        ->label('Kirim Akses Login')
                        ->icon('heroicon-m-chat-bubble-left-ellipsis')
                        ->color('success')
                        ->visible(fn (Registration $record): bool => filled($record->whatsapp))
                        ->url(fn (Registration $record): ?string => \App\Http\Controllers\SpmbController::tautanAksesWa($record))
                        ->openUrlInNewTab(),

                    Action::make('verifikasi_bayar')
                        ->label('Verifikasi pembayaran formulir')
                        ->icon('heroicon-o-banknotes')
                        ->color('success')
                        ->visible(fn (Registration $record): bool => in_array($record->status, ['baru', 'dihubungi'], true))
                        ->modalHeading('Verifikasi pembayaran formulir')
                        ->modalDescription('Setelah diverifikasi, pendaftar otomatis masuk tahap "Lengkapi formulir".')
                        ->modalContent(fn (Registration $record) => view('filament.bukti-pembayaran', ['record' => $record]))
                        ->modalSubmitActionLabel('Ya, verifikasi')
                        ->action(function (Registration $record): void {
                            $record->update(['status' => 'lengkapi_formulir']);

                            Notification::make()
                                ->title('Pembayaran terverifikasi')
                                ->body($record->nomor . ' → Lengkapi formulir. Pendaftar otomatis diminta mengisi formulir.')
                                ->success()
                                ->send();
                        }),

                    Action::make('lihat_bukti')
                        ->label('Lihat bukti pembayaran')
                        ->icon('heroicon-o-photo')
                        ->visible(fn (Registration $record): bool => (bool) $record->bukti_transfer)
                        ->url(fn (Registration $record): ?string => $record->bukti_transfer_url)
                        ->openUrlInNewTab(),

                    Action::make('terima')
                        ->label('Terima')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->visible(fn (Registration $record): bool => ! in_array($record->status, ['diterima', 'ditolak'], true))
                        ->requiresConfirmation()
                        ->action(function (Registration $record): void {
                            $record->update(['status' => 'diterima']);

                            Notification::make()->title($record->nomor . ' diterima')->success()->send();
                        }),

                    Action::make('tolak')
                        ->label('Tolak')
                        ->icon('heroicon-o-x-circle')
                        ->color('danger')
                        ->visible(fn (Registration $record): bool => ! in_array($record->status, ['diterima', 'ditolak'], true))
                        ->requiresConfirmation()
                        ->action(function (Registration $record): void {
                            $record->update(['status' => 'ditolak']);

                            Notification::make()->title($record->nomor . ' ditolak')->warning()->send();
                        }),

                    \App\Filament\Resources\Registrations\Actions\AksiPendaftaran::hapus(),
                ])->label('Tindak lanjut'),
            ])
            ->toolbarActions([
                BulkAction::make('kartu_peserta')
                    ->label('Cetak kartu peserta')
                    ->icon('heroicon-o-printer')
                    ->color('gray')
                    ->modalHeading(fn (Collection $records): string => 'Cetak '.$records->count().' kartu peserta')
                    ->modalContent(fn (Collection $records) => view('filament.kartu-peserta-bulk', [
                        'jumlah' => $records->count(),
                        'tautan' => route('kartu-peserta.banyak', [
                            'ids' => $records->pluck('id')->implode(','),
                        ]),
                    ]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup')
                    ->action(fn () => null)
                    ->deselectRecordsAfterCompletion(),

                BulkAction::make('tetapkan_gelombang')
                    ->label('Tetapkan gelombang')
                    ->icon('heroicon-o-calendar-days')
                    ->color('primary')
                    ->schema([
                        Select::make('gelombang_id')
                            ->label('Gelombang SPMB')
                            ->options(fn (): array => self::pilihanGelombang())
                            ->required()
                            ->native(false)
                            ->helperText('Berlaku untuk semua pendaftar yang dipilih. Menentukan jadwal hari tes & paket soal.'),
                    ])
                    ->action(function (Collection $records, array $data): void {
                        $gel = SpmbGelombang::find($data['gelombang_id']);
                        $jumlah = 0;

                        foreach ($records as $record) {
                            $record->update(['gelombang_id' => $gel?->id]);
                            $jumlah++;
                        }

                        Notification::make()
                            ->title('Gelombang ditetapkan')
                            ->body($jumlah.' pendaftar -> '.($gel?->nama ?? '-').'.')
                            ->success()
                            ->send();
                    })
                    ->deselectRecordsAfterCompletion(),

                BulkAction::make('keputusan_serentak')
                    ->label('Keputusan tes terlewat')
                    ->icon('heroicon-o-exclamation-triangle')
                    ->color('warning')
                    ->schema([
                        Select::make('keputusan_terlewat')
                            ->label('Keputusan panitia')
                            ->options(Registration::KEPUTUSAN_TERLEWAT)
                            ->required()
                            ->live()
                            ->native(false)
                            ->default('ikut_berikutnya'),

                        Select::make('tes_ikut_jadwal_id')
                            ->label('Jadwal tes susulan')
                            ->options(fn (): array => self::pilihanJadwalTes())
                            ->visible(fn (Get $get): bool => $get('keputusan_terlewat') === 'ikut_berikutnya')
                            ->required(fn (Get $get): bool => $get('keputusan_terlewat') === 'ikut_berikutnya')
                            ->native(false),
                    ])
                    ->action(function (Collection $records, array $data): void {
                        $ikut = $data['keputusan_terlewat'] === 'ikut_berikutnya';
                        $jadwal = $ikut ? SpmbJadwalTes::find($data['tes_ikut_jadwal_id'] ?? null) : null;
                        $jumlah = 0;

                        foreach ($records as $record) {
                            $ubah = [
                                'keputusan_terlewat' => $data['keputusan_terlewat'],
                                'tes_ikut_jadwal_id' => $jadwal?->id,
                                'keputusan_pada' => now(),
                                'keputusan_oleh' => auth()->user()?->name,
                            ];

                            if ($jadwal && $jadwal->gelombang_id && (int) $record->gelombang_id !== (int) $jadwal->gelombang_id) {
                                $ubah['gelombang_id'] = $jadwal->gelombang_id;
                            }

                            $record->update($ubah);
                            $jumlah++;
                        }

                        Notification::make()
                            ->title($ikut ? 'Diikutkan ke tes berikutnya' : 'Tidak diikutkan')
                            ->body($jumlah.' pendaftar diperbarui.')
                            ->success()
                            ->send();
                    })
                    ->deselectRecordsAfterCompletion(),

                BulkAction::make('tetapkan_hari')
                    ->label('Tetapkan hari tes')
                    ->icon('heroicon-o-calendar-days')
                    ->color('primary')
                    ->modalHeading(fn (Collection $records): string => 'Tetapkan hari tes untuk '.$records->count().' peserta')
                    ->modalDescription('Berlaku untuk semua yang dipilih. Kosongkan untuk mengembalikan ke otomatis (hari tes akademik terdekat).')
                    ->schema([
                        Select::make('jadwal_tes_id')
                            ->label('Hari tes')
                            ->options(fn (): array => self::pilihanHariTesSemua())
                            ->placeholder('Otomatis — hari tes terdekat')
                            ->native(false)
                            ->helperText('Bila hari tes milik gelombang lain, gelombang tiap peserta ikut dipindahkan.'),
                    ])
                    ->action(function (Collection $records, array $data): void {
                        $jadwal = filled($data['jadwal_tes_id'] ?? null) ? SpmbJadwalTes::find($data['jadwal_tes_id']) : null;

                        foreach ($records as $record) {
                            $ubah = ['jadwal_tes_id' => $jadwal?->id];

                            if ($jadwal && $jadwal->gelombang_id && (int) $record->gelombang_id !== (int) $jadwal->gelombang_id) {
                                $ubah['gelombang_id'] = $jadwal->gelombang_id;
                            }

                            $record->update($ubah);
                        }

                        Notification::make()
                            ->title($jadwal ? 'Hari tes ditetapkan' : 'Hari tes kembali otomatis')
                            ->body($records->count().' peserta diperbarui'.($jadwal ? ' ke '.$jadwal->waktu_label : '').'.')
                            ->success()
                            ->send();
                    })
                    ->deselectRecordsAfterCompletion(),

                BulkAction::make('hapus_terpilih')
                    ->label('Hapus data terpilih')
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->modalHeading(fn (Collection $records): string => 'Hapus '.$records->count().' data pendaftar?')
                    ->modalDescription('Khusus isian ganda/spam. Seluruh data terpilih beserta formulir, biodata, hasil tes, pas foto, dan bukti transfer akan dihapus dari daftar — tidak dihitung sebagai "ditolak". Cadangan JSON tiap data disimpan di server.')
                    ->modalSubmitActionLabel('Ya, hapus semua')
                    ->schema([
                        TextInput::make('konfirmasi')
                            ->label('Ketik HAPUS untuk melanjutkan')
                            ->required()
                            ->rules([
                                fn (): \Closure => function (string $attribute, $value, \Closure $fail): void {
                                    if (strtoupper(trim((string) $value)) !== 'HAPUS') {
                                        $fail('Ketik HAPUS (huruf besar) untuk mengonfirmasi penghapusan.');
                                    }
                                },
                            ])
                            ->helperText('Pengaman tambahan untuk tindakan yang tidak bisa dibatalkan dari panel.'),
                    ])
                    ->action(function (Collection $records, array $data, Component $livewire): void {
                        if (strtoupper(trim((string) ($data['konfirmasi'] ?? ''))) !== 'HAPUS') {
                            return;
                        }

                        $jumlah = 0;

                        foreach ($records as $record) {
                            \App\Support\HapusPendaftar::hapus($record, auth()->id(), auth()->user()?->name);
                            $jumlah++;
                        }

                        Notification::make()
                            ->title($jumlah.' data pendaftar dihapus')
                            ->body('Data tidak lagi masuk daftar (bukan status "ditolak"). Cadangan JSON tersimpan di storage/app/private/hapus-pendaftar.')
                            ->success()
                            ->persistent()
                            ->send();

                        $livewire->redirect(RegistrationResource::getUrl('index'));
                    })
                    ->deselectRecordsAfterCompletion(),
            ]);
    }

    /** Pilihan hari tes untuk aksi massal (semua gelombang, dikelompokkan per tanggal). */
    public static function pilihanHariTesSemua(): array
    {
        $jadwal = SpmbJadwalTes::query()
            ->where('aktif', true)
            ->with('gelombang')
            ->orderBy('tanggal')
            ->get();

        $opsi = [];

        foreach ($jadwal->groupBy(fn (SpmbJadwalTes $j): string => $j->gelombang_id.'|'.($j->tanggal?->toDateString() ?? 'x')) as $baris) {
            $akademik = $baris->firstWhere('jenis', 'akademik') ?? $baris->first();
            $tanggal = $akademik->tanggal;

            $opsi[$akademik->id] = ($tanggal?->locale('id')->translatedFormat('l, j F Y') ?? 'Tanggal menyusul')
                .' · '.($baris->first()->gelombang?->nama ?? 'gelombang lain')
                .' · '.$baris->count().' tahapan';
        }

        return $opsi;
    }

    /** Pilihan gelombang untuk aksi penetapan. */
    public static function pilihanGelombang(): array
    {
        return SpmbGelombang::query()
            ->orderByDesc('mulai')
            ->get()
            ->mapWithKeys(fn (SpmbGelombang $g): array => [
                $g->id => $g->nama.' - '.$g->tahun_ajaran.' ('.$g->rentang_label.')',
            ])
            ->all();
    }

    /** Pilihan jadwal hari tes akademik (semua gelombang) untuk tes susulan. */
    public static function pilihanJadwalTes(): array
    {
        return SpmbJadwalTes::query()
            ->where('aktif', true)
            ->where('jenis', 'akademik')
            ->with('gelombang')
            ->orderBy('tanggal')
            ->get()
            ->mapWithKeys(fn (SpmbJadwalTes $j): array => [
                $j->id => ($j->gelombang?->nama ?? '-').' - '.($j->tanggal?->locale('id')->translatedFormat('l, j F Y') ?? 'tanggal belum diisi'),
            ])
            ->all();
    }
}
