<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\AktivitasAdminResource\Pages;
use App\Models\AktivitasAdmin;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class AktivitasAdminResource extends Resource
{
    protected static ?string $model = AktivitasAdmin::class;

    protected static ?string $navigationIcon = 'heroicon-o-clock';

    protected static ?string $navigationLabel = 'Log Aktivitas';

    protected static ?string $pluralModelLabel = 'Log Aktivitas Admin';

    protected static ?string $modelLabel = 'Log Aktivitas';

    protected static ?int $navigationSort = 99;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('created_at')
                ->label('Waktu')
                ->disabled(),
            Forms\Components\TextInput::make('pengguna.nama')
                ->label('Admin')
                ->disabled(),
            Forms\Components\TextInput::make('jenis_aktivitas')
                ->label('Aktivitas')
                ->disabled(),
            Forms\Components\TextInput::make('modul')
                ->label('Modul')
                ->disabled(),
            Forms\Components\TextInput::make('data_id')
                ->label('ID Data')
                ->disabled(),
            Forms\Components\Textarea::make('deskripsi')
                ->label('Deskripsi')
                ->disabled()
                ->columnSpanFull(),
            Forms\Components\Textarea::make('data_lama')
                ->label('Data Sebelum')
                ->formatStateUsing(fn ($state): string => $state === null
                    ? '-'
                    : json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE))
                ->disabled()
                ->dehydrated(false)
                ->rows(6),
            Forms\Components\Textarea::make('data_baru')
                ->label('Data Sesudah')
                ->formatStateUsing(fn ($state): string => $state === null
                    ? '-'
                    : json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE))
                ->disabled()
                ->dehydrated(false)
                ->rows(6),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Waktu')
                    ->dateTime('d M Y H:i')
                    ->sortable(),

                Tables\Columns\TextColumn::make('pengguna.nama')
                    ->label('Admin')
                    ->searchable(),

                Tables\Columns\BadgeColumn::make('jenis_aktivitas')
                    ->label('Aktivitas')
                    ->colors([
                        'success' => ['create', 'persetujuan'],
                        'warning' => 'update',
                        'danger' => ['delete', 'penolakan', 'pembatalan'],
                        'info' => 'login',
                        'primary' => 'export',
                    ]),

                Tables\Columns\TextColumn::make('modul')
                    ->label('Modul')
                    ->badge()
                    ->formatStateUsing(fn ($state) => ucfirst($state ?? '-')),

                Tables\Columns\TextColumn::make('deskripsi')
                    ->label('Deskripsi')
                    ->limit(50),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('jenis_aktivitas')
                    ->label('Jenis Aktivitas')
                    ->options([
                        'create' => 'Create',
                        'update' => 'Update',
                        'delete' => 'Delete',
                        'login' => 'Login',
                        'export' => 'Export',
                        'persetujuan' => 'Persetujuan',
                        'penolakan' => 'Penolakan',
                        'pembatalan' => 'Pembatalan',
                    ]),

                Tables\Filters\SelectFilter::make('modul')
                    ->label('Modul')
                    ->options([
                        'pengguna' => 'Pengguna',
                        'harga_sampah' => 'Harga Sampah',
                        'konten_edukasi' => 'Konten Edukasi',
                        'penarikan_saldo' => 'Penarikan Saldo',
                        'transaksi_penyetoran' => 'Setoran',
                    ]),
            ])
            ->actions([
                Tables\Actions\ViewAction::make()
                    ->label('Lihat')
                    ->icon('heroicon-o-eye'),
            ])
            ->bulkActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAktivitasAdmins::route('/'),
        ];
    }
}