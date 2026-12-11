<?php

namespace App\Filament\Resources\Undangans\Tables;

use App\Models\Undangan;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class UndangansTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('nama_tamu')
            ->columns([
                TextColumn::make('nama_tamu')
                    ->label('Nama tamu')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->description(fn (Undangan $r) => $r->keterangan),

                TextColumn::make('tautan')
                    ->label('Tautan undangan')
                    ->copyable()
                    ->copyableState(fn (Undangan $r) => $r->tautan)
                    ->copyMessage('Tautan disalin')
                    ->copyMessageDuration(2500)
                    ->limit(46)
                    ->url(fn (Undangan $r) => $r->tautan, shouldOpenInNewTab: true)
                    ->color('primary'),

                TextColumn::make('kategori')
                    ->label('Kategori')
                    ->formatStateUsing(fn ($state) => Undangan::KATEGORI[$state] ?? '—')
                    ->badge()
                    ->color('gray')
                    ->toggleable(),

                TextColumn::make('jenis')
                    ->label('Jenis tautan')
                    ->badge()
                    ->state(fn (Undangan $r) => ($r->kategori === 'guru') ? 'Umum (guru)' : 'Pribadi')
                    ->color(fn (string $state) => $state === 'Pribadi' ? 'gray' : 'info'),

                TextColumn::make('konfirmasis_count')
                    ->counts('konfirmasis')
                    ->label('Konfirmasi')
                    ->alignCenter()
                    ->badge()
                    ->color(fn ($state) => $state > 0 ? 'success' : 'gray'),

                TextColumn::make('status_hadir')
                    ->label('Konfirmasi')
                    ->formatStateUsing(fn (Undangan $r) => $r->status_label)
                    ->badge()
                    ->color(fn (string $state) => match ($state) {
                        'hadir' => 'success',
                        'tidak' => 'danger',
                        default => 'gray',
                    }),

                TextColumn::make('jumlah_hadir')
                    ->label('Hadir')
                    ->alignCenter()
                    ->placeholder('—')
                    ->toggleable(),

                TextColumn::make('dibuka')
                    ->label('Dibuka')
                    ->alignCenter()
                    ->sortable()
                    ->badge()
                    ->color(fn ($state) => $state > 0 ? 'info' : 'gray'),

                IconColumn::make('aktif')
                    ->label('Aktif')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('status_hadir')
                    ->label('Konfirmasi')
                    ->options(Undangan::STATUS),
                SelectFilter::make('kategori')
                    ->label('Kategori')
                    ->options(Undangan::KATEGORI),
                TernaryFilter::make('aktif')
                    ->label('Tautan aktif'),
            ])
            ->recordActions([
                Action::make('bagikan')
                    ->label('Bagikan ke WA')
                    ->tooltip('Buka WhatsApp dan pilih kontak tujuan')
                    ->icon('heroicon-o-share')
                    ->color('success')
                    ->url(fn (Undangan $r) => $r->tautan_wa_umum)
                    ->openUrlInNewTab(),

                Action::make('salin_teks')
                    ->label('Salin teks undangan')
                    ->tooltip('Salin teks lengkap (nama, acara, dan tautan) untuk dipaste di WhatsApp')
                    ->icon('heroicon-o-clipboard-document')
                    ->color('gray')
                    ->alpineClickHandler(fn (Undangan $r): string => $r->skripSalinTeks()),

                Action::make('wa')
                    ->label('Kirim WhatsApp')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('success')
                    ->url(fn (Undangan $r) => $r->tautan_wa)
                    ->openUrlInNewTab()
                    ->visible(fn (Undangan $r) => filled($r->tautan_wa)),

                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
