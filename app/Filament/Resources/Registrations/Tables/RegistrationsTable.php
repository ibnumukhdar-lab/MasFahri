<?php

namespace App\Filament\Resources\Registrations\Tables;

use App\Filament\Resources\Registrations\RegistrationResource;
use App\Filament\Resources\Registrations\Schemas\RegistrationForm;
use App\Filament\Resources\Registrations\Schemas\RegistrationInfolist;
use App\Models\Registration;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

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
                    ->placeholder('—')
                    ->badge()
                    ->color('gray')
                    ->toggleable(),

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

                TextColumn::make('created_at')
                    ->label('Masuk')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->filters([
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

                ActionGroup::make([
                    \App\Filament\Resources\Registrations\Actions\AksiPendaftaran::kirimWa(),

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
                ])->label('Tindak lanjut'),
            ])
            ->toolbarActions([
                //
            ]);
    }
}
