<?php

namespace App\Filament\Resources\ReuniKonfirmasis\Tables;

use App\Models\ReuniKonfirmasi;
use App\Support\PesanWa;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ReuniKonfirmasisTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('nama')
                    ->label('Nama alumni')
                    ->description(fn (ReuniKonfirmasi $record): string => $record->kode)
                    ->searchable(['nama', 'kode'])
                    ->wrap(),

                TextColumn::make('kode')
                    ->label('Kode')
                    ->searchable()
                    ->copyable()
                    ->fontFamily('mono')
                    ->size('sm')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('whatsapp')
                    ->label('WhatsApp')
                    ->searchable()
                    ->copyable(),

                TextColumn::make('angkatan')
                    ->label('Lulus')
                    ->badge()
                    ->color('gray')
                    ->placeholder('—')
                    ->sortable(),

                TextColumn::make('jumlah_orang')
                    ->label('Orang')
                    ->numeric()
                    ->alignCenter()
                    ->sortable(),

                TextColumn::make('hadir')
                    ->label('Kehadiran')
                    ->badge()
                    ->state(fn (ReuniKonfirmasi $record): string => $record->sudahHadir() ? 'Sudah check-in' : 'Belum check-in')
                    ->color(fn (string $state): string => $state === 'Sudah check-in' ? 'success' : 'gray')
                    ->tooltip(fn (ReuniKonfirmasi $record): ?string => $record->hadir_pada?->locale('id')->translatedFormat('j F Y, H.i')),

                TextColumn::make('created_at')
                    ->label('Konfirmasi')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('angkatan')
                    ->label('Tahun lulus')
                    ->options(fn (): array => ReuniKonfirmasi::query()
                        ->whereNotNull('angkatan')
                        ->distinct()
                        ->orderByDesc('angkatan')
                        ->pluck('angkatan', 'angkatan')
                        ->all()),

                SelectFilter::make('kehadiran')
                    ->label('Kehadiran')
                    ->options(['belum' => 'Belum check-in', 'sudah' => 'Sudah check-in'])
                    ->query(fn ($query, array $data) => match ($data['value'] ?? null) {
                        'sudah' => $query->whereNotNull('hadir_pada'),
                        'belum' => $query->whereNull('hadir_pada'),
                        default => $query,
                    }),
            ])
            ->recordActions([
                Action::make('check_in')
                    ->label('Tandai check-in')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->visible(fn (ReuniKonfirmasi $record): bool => ! $record->sudahHadir())
                    ->requiresConfirmation()
                    ->modalHeading('Tandai alumni sudah hadir?')
                    ->modalDescription(fn (ReuniKonfirmasi $record): string => $record->nama.' ('.$record->kode.') · '.$record->jumlah_orang.' orang')
                    ->action(function (ReuniKonfirmasi $record): void {
                        $record->update(['hadir_pada' => now()]);

                        Notification::make()
                            ->title($record->nama.' ditandai hadir')
                            ->success()
                            ->send();
                    }),

                Action::make('batal_check_in')
                    ->label('Batalkan check-in')
                    ->icon('heroicon-o-arrow-uturn-left')
                    ->color('gray')
                    ->visible(fn (ReuniKonfirmasi $record): bool => $record->sudahHadir())
                    ->requiresConfirmation()
                    ->action(function (ReuniKonfirmasi $record): void {
                        $record->update(['hadir_pada' => null]);

                        Notification::make()->title('Check-in dibatalkan')->warning()->send();
                    }),

                Action::make('wa')
                    ->label('Chat WhatsApp')
                    ->icon('heroicon-o-chat-bubble-left-right')
                    ->color('success')
                    ->visible(fn (ReuniKonfirmasi $record): bool => PesanWa::valid($record->whatsapp))
                    ->url(fn (ReuniKonfirmasi $record): string => PesanWa::tautan(
                        $record->whatsapp,
                        'Assalamu\'alaikum '.$record->nama.', kami panitia Reuni Alumni SMA IT Arafah. '
                        .'Konfirmasi kehadiran Anda ('.$record->kode.') sudah kami terima. '
                        .'Lokasi acara Rabu, 9 Desember 2026 (ba\'da Isya) akan kami informasikan di sini. Jazakumullah khairan.',
                    ))
                    ->openUrlInNewTab(),

                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('Belum ada konfirmasi')
            ->emptyStateDescription('Konfirmasi masuk otomatis dari halaman smaitarafah.sch.id/reuni-alumni.')
            ->emptyStateIcon('heroicon-o-user-group');
    }
}
