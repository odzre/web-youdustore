<?php

namespace App\Filament\Resources;

use App\Filament\Resources\VoucherResource\Pages;
use App\Models\Voucher;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Forms\Components\{
    Select,
    TextInput,
    DateTimePicker,
    Toggle,
    Textarea
};
use Filament\Tables\Columns\{
    TextColumn,
    BadgeColumn
};
use Filament\Resources\Resource;

class VoucherResource extends Resource
{
    protected static ?string $model = Voucher::class;

    protected static ?string $navigationIcon = 'heroicon-o-ticket';
    protected static ?string $navigationGroup = 'Manajemen Voucher';
    protected static ?string $navigationLabel = 'Voucher';
    protected static ?string $pluralModelLabel = 'Voucher';
    protected static ?string $slug = 'vouchers';

    public static function form(Form $form): Form
    {
        return $form->schema([
            TextInput::make('code')
                ->label('Kode Voucher')
                ->placeholder('Contoh: PROMOHEMAT')
                ->helperText('Kode unik yang dimasukkan user saat checkout')
                ->required()
                ->unique(ignoreRecord: true)
                ->maxLength(20),

            Select::make('type')
                ->label('Jenis Diskon')
                ->options([
                    'percentage' => 'Persentase (%)',
                    'fixed'      => 'Potongan Tetap (Rp)',
                ])
                ->required()
                ->helperText('Pilih apakah diskon berupa persen (%) atau nominal tetap (Rp).'),

            TextInput::make('amount')
                ->label('Nilai Diskon')
                ->placeholder('Contoh: 10 (untuk 10%) atau 5000 (Rp 5.000)')
                ->helperText('Isi sesuai tipe diskon, persen atau nominal rupiah.')
                ->numeric()
                ->minValue(0)
                ->required(),

            TextInput::make('max_discount')
                ->label('Batas Nominal Diskon')
                ->placeholder('Contoh: 20000')
                ->helperText('Diskon maksimal yang bisa diberikan. Kosongkan jika tidak ada batas.')
                ->numeric()
                ->nullable(),

            TextInput::make('min_amount')
                ->label('Minimal Pembelian')
                ->placeholder('Contoh: 10000')
                ->helperText('Minimal total belanja agar voucher bisa digunakan.')
                ->numeric()
                ->default(0),

            TextInput::make('usage_limit')
                ->label('Total Batas Penggunaan')
                ->placeholder('Contoh: 100')
                ->helperText('Berapa kali voucher bisa digunakan secara global. Kosongkan jika unlimited.')
                ->numeric()
                ->nullable(),

            TextInput::make('max_daily_usage')
                ->label('Batas Harian')
                ->placeholder('Contoh: 5')
                ->helperText('Berapa kali voucher ini bisa dipakai dalam 1 hari.')
                ->numeric()
                ->nullable(),

            TextInput::make('max_usage_per_id')
                ->label('Batas Per ID Game / Server')
                ->placeholder('Contoh: 1')
                ->helperText('Jumlah maksimal penggunaan voucher untuk satu ID Game atau server tertentu.')
                ->numeric()
                ->nullable(),

            TextInput::make('max_usage_per_ip')
                ->label('Batas Per IP')
                ->placeholder('Contoh: 2')
                ->helperText('Maksimal penggunaan voucher per alamat IP.')
                ->numeric()
                ->nullable(),

            TextInput::make('max_usage_per_device')
                ->label('Batas Per Device')
                ->placeholder('Contoh: 2')
                ->helperText('Maksimal penggunaan voucher per device/browser.')
                ->numeric()
                ->nullable(),

            Select::make('game_id')
                ->label('Berlaku Untuk Game')
                ->relationship('game', 'title')
                ->placeholder('Pilih game jika voucher khusus untuk game tertentu')
                ->helperText('Kosongkan jika voucher bisa digunakan untuk semua game.')
                ->nullable()
                ->searchable()
                ->preload(),


            Select::make('allowed_roles')
                ->label('Voucher Khusus Role')
                ->multiple()
                ->options([
                    'basic'    => 'Basic',
                    'gold'     => 'Gold',
                    'platinum' => 'Platinum',
                    'reseller' => 'Reseller',
                    'seller'   => 'Seller',
                    'admin'    => 'Admin',
                ])
                ->placeholder('Pilih role yang bisa menggunakan voucher ini')
                ->helperText('Kosongkan jika voucher bisa dipakai untuk guest.'),


            Textarea::make('note')
                ->label('Catatan')
                ->placeholder('Contoh: Voucher ini hanya berlaku untuk event akhir tahun')
                ->rows(2)
                ->nullable(),

            DateTimePicker::make('expires_at')
                ->label('Tanggal Kadaluarsa')
                ->helperText('Voucher tidak bisa dipakai setelah tanggal ini.')
                ->nullable(),

            Toggle::make('is_active')
                ->label('Voucher Aktif')
                ->helperText('Matikan jika voucher ingin dinonaktifkan sementara.')
                ->default(true),
            Toggle::make('is_public')
                ->label('Voucher Publik')
                ->helperText('Jika dimatikan, voucher tidak tampil tetapi tetap bisa dipakai jika user memasukkan kodenya.')
                ->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('code')->label('Kode')->sortable()->searchable(),
            TextColumn::make('type')->label('Tipe'),
            TextColumn::make('amount')->label('Diskon')
                ->formatStateUsing(
                    fn($state, $record) =>
                    $record->type === 'percentage'
                        ? $state . '%'
                        : 'Rp ' . number_format($state, 0, ',', '.')
                ),
            TextColumn::make('min_amount')->label('Min. Pembelian')
                ->formatStateUsing(fn($state) => 'Rp ' . number_format($state, 0, ',', '.')),
            TextColumn::make('max_discount')->label('Maks Diskon'),
            TextColumn::make('usage_limit')->label('Limit'),
            TextColumn::make('used')->label('Terpakai'),
            TextColumn::make('max_daily_usage')->label('Harian'),
            TextColumn::make('max_usage_per_id')->label('Per ID Game/Server'),
            TextColumn::make('game.title')->label('Game'),
            // TextColumn::make('allowed_roles')->label('Role'),
            TextColumn::make('note')->label('Catatan')->limit(20),
            TextColumn::make('expires_at')->label('Kadaluarsa')->dateTime(),
            BadgeColumn::make('is_active')->label('Status')
                ->formatStateUsing(fn($state) => $state ? 'Aktif' : 'Nonaktif')
                ->colors([
                    'success' => fn($state) => $state,
                    'danger'  => fn($state) => !$state,
                ]),

            BadgeColumn::make('is_public')
                ->label('Publik?')
                ->formatStateUsing(fn($state) => $state ? 'Ya' : 'Tidak')
                ->colors([
                    'success' => fn($state) => $state,
                    'danger' => fn($state) => !$state,
                ]),

        ])
            ->defaultSort('created_at', 'desc')
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make(),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListVouchers::route('/'),
            'create' => Pages\CreateVoucher::route('/create'),
            'edit'   => Pages\EditVoucher::route('/{record}/edit'),
        ];
    }
}
