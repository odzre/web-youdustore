<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PaymentMethodResource\Pages;
use App\Models\PaymentMethod;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Forms\Components\Select;
use Filament\Tables\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;

class PaymentMethodResource extends Resource
{
    protected static ?string $model = PaymentMethod::class;

    protected static ?string $navigationGroup = 'Manajemen Website';
    protected static ?string $navigationLabel = 'Metode Pembayaran';
    protected static ?string $pluralModelLabel = 'Daftar Metode Pembayaran';
    protected static ?string $navigationIcon = 'heroicon-o-banknotes';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([

                /**
                 * ================
                 * Gambar Provider
                 * ================
                 */
                Forms\Components\FileUpload::make('images')
                    ->label('Upload Gambar')
                    ->image()
                    ->disk('public')
                    ->directory('payment')
                    ->preserveFilenames()
                    ->visibility('public')
                    ->helperText('Upload gambar provider.'),

                Forms\Components\TextInput::make('name')
                    ->required()
                    ->maxLength(191),

                Forms\Components\Select::make('provider')
                    ->label('Provider')
                    ->options([
                        'tripay'          => 'Tripay',
                        'duitku'          => 'Duitku',
                        'tokopay'         => 'Tokopay',
                        'ipaymu'          => 'iPaymu',
                        'paydisini'       => 'Paydisini',
                        'payin'           => 'PAYIN',
                        'genspay'         => 'GensPay',
                        'odzre_pay'       => 'OdzrePay (pay.odzreshop.id)',
                        'gopay_merchant'  => 'GoPay Merchant (Odzre)',
                        'orderkouta'      => 'OrderKuota (Odzre)',
                        'manual'          => 'Manual',
                    ])
                    ->required()
                    ->reactive(),

                Forms\Components\TextInput::make('code')
                    ->required()
                    ->maxLength(191),

                Forms\Components\TextInput::make('group')
                    ->required()
                    ->maxLength(191),

                Forms\Components\TextInput::make('type')
                    ->required()
                    ->maxLength(191),

                Forms\Components\TextInput::make('account_name')
                    ->label('Nama Rekening')
                    ->maxLength(191)
                    ->visible(fn($get) => $get('provider') === 'manual'),

                Forms\Components\TextInput::make('account_number')
                    ->label('Nomor Rekening')
                    ->maxLength(191)
                    ->visible(fn($get) => $get('provider') === 'manual'),

                /**
                 * =====================
                 * Upload QRIS Manual
                 * =====================
                 */
                Forms\Components\FileUpload::make('manual_qris')
                    ->label('Upload QRIS Manual')
                    ->disk('public')
                    ->directory('payment/qris')
                    ->image()
                    ->preserveFilenames()
                    ->nullable()
                    ->visibility('public')
                    ->visible(fn($get) => $get('provider') === 'manual'),

                Forms\Components\TextInput::make('fee')
                    ->numeric()
                    ->required(),

                Forms\Components\TextInput::make('fee_percent')
                    ->numeric()
                    ->required(),

                Forms\Components\TextInput::make('minimum_amount')
                    ->numeric()
                    ->required(),

                Forms\Components\TextInput::make('maximum_amount')
                    ->numeric()
                    ->required(),

                Forms\Components\Toggle::make('status')
                    ->label('Aktif')
                    ->default(true),

                Forms\Components\Toggle::make('is_deposit')
                    ->label('Deposit')
                    ->default(false),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('images')
                    ->square(),

                Tables\Columns\TextColumn::make('name')->searchable(),
                Tables\Columns\TextColumn::make('code')->searchable(),
                Tables\Columns\TextColumn::make('provider')->searchable(),
                Tables\Columns\TextColumn::make('group')->sortable(),
                Tables\Columns\TextColumn::make('type'),
                Tables\Columns\TextColumn::make('fee')->numeric()->sortable(),
                Tables\Columns\TextColumn::make('fee_percent')->numeric()->sortable(),
                Tables\Columns\IconColumn::make('status')->boolean(),
                Tables\Columns\IconColumn::make('is_deposit')->boolean(),
                Tables\Columns\TextColumn::make('updated_at')->dateTime()->sortable(),
            ])
            ->headerActions([
                Action::make('getPaymentChannels')
                    ->label('Ambil Payment Channel')
                    ->requiresConfirmation()
                    ->form([
                        Select::make('provider')
                            ->label('Pilih Provider')
                            ->options([
                                'tripay' => 'Tripay',
                                'duitku' => 'Duitku',
                                'tokopay' => 'Tokopay',
                                'ipaymu' => 'iPaymu',
                                'payin' => 'PAYIN',
                                'genspay' => 'GensPay',
                                'odzre_pay' => 'OdzrePay',
                                'manual' => 'Manual',
                            ])
                            ->required(),
                    ])
                    ->color('primary')
                    ->action(function (array $data) {
                        try {
                            Artisan::call('payment:fetch-channels', ['provider' => $data['provider']]);

                            Notification::make()
                                ->title('Berhasil')
                                ->body("Payment channel dari {$data['provider']} telah diperbarui.")
                                ->success()
                                ->send();
                        } catch (\Exception $e) {
                            Notification::make()
                                ->title('Error')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListPaymentMethods::route('/'),
            'create' => Pages\CreatePaymentMethod::route('/create'),
            'edit'   => Pages\EditPaymentMethod::route('/{record}/edit'),
        ];
    }
}
