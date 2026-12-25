<?php

namespace App\Filament\Resources;

use App\Filament\Resources\FailedOrderResource\Pages;
use App\Models\Order;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Actions\Action;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Log;

class FailedOrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static ?string $navigationLabel = 'Failed Order';
    protected static ?string $pluralModelLabel = 'Daftar Order Failed';
    protected static ?string $navigationIcon = 'heroicon-o-exclamation-circle';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('order_id')->disabled(),
            Forms\Components\TextInput::make('games')->disabled(),
            Forms\Components\TextInput::make('product')->disabled(),
            Forms\Components\TextInput::make('code_product')->disabled(),
            Forms\Components\TextInput::make('id_games')->disabled(),
            Forms\Components\TextInput::make('server_games')->disabled(),
            Forms\Components\TextInput::make('email')->disabled(),
            Forms\Components\TextInput::make('whatsapp')->disabled(),
            Forms\Components\TextInput::make('price')->disabled(),
            Forms\Components\TextInput::make('discount_price')->disabled(),
            Forms\Components\TextInput::make('profit')->disabled(),
            Forms\Components\TextInput::make('total_price')->disabled(),
            Forms\Components\TextInput::make('payment_name')->disabled(),
            Forms\Components\TextInput::make('payment_method')->disabled(),
            Forms\Components\TextInput::make('payment_code')->disabled(),
            Forms\Components\TextInput::make('expired_time')->disabled(),

            Forms\Components\Select::make('payment_status')
                ->options([
                    'PAID' => 'PAID',
                    'UNPAID' => 'UNPAID',
                    'EXPIRED' => 'EXPIRED',
                    'FAILED' => 'FAILED',
                ])
                ->required(),

            Forms\Components\Select::make('buy_status')
                ->options([
                    'Sukses' => 'Sukses',
                    'Pending' => 'Pending',
                    'Gagal' => 'Gagal',
                    'Batal' => 'Batal',
                ])
                ->required(),

            Forms\Components\TextInput::make('serial_number')->disabled(),
            Forms\Components\Textarea::make('df_message')->disabled(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('order_id')->searchable(),
                Tables\Columns\TextColumn::make('ref_id')->searchable(),
                Tables\Columns\TextColumn::make('provider')
                    ->label('Provider')
                    ->formatStateUsing(fn($state) => ucfirst($state)),
                Tables\Columns\TextColumn::make('price')->money('IDR')->sortable(),
                Tables\Columns\TextColumn::make('id_games')->searchable(),
                Tables\Columns\TextColumn::make('server_games')->searchable(),
                Tables\Columns\TextColumn::make('whatsapp')->searchable(),

                Tables\Columns\TextColumn::make('payment_status')
                    ->label('Status Pembayaran')
                    ->badge()
                    ->color(fn($state) => match ($state) {
                        'UNPAID' => 'warning',
                        'PAID' => 'success',
                        'FAILED', 'EXPIRED' => 'danger',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('buy_status')
                    ->label('Status Pembelian')
                    ->badge()
                    ->color(fn($state) => match ($state) {
                        'Pending' => 'warning',
                        'Sukses' => 'success',
                        'Batal', 'Gagal' => 'danger',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Waktu Transaksi')
                    ->dateTime()
                    ->sortable(),

                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),

                Action::make('retry')
                    ->label('Retry Provider')
                    ->icon('heroicon-o-arrow-path')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->visible(
                        fn($record) =>
                        $record->payment_status === 'PAID' && $record->buy_status === 'Gagal'
                    )
                    ->form([
                        Forms\Components\TextInput::make('id_games')
                            ->label('ID Game')
                            ->required()
                            ->default(fn($record) => $record->id_games),

                        Forms\Components\TextInput::make('server_games')
                            ->label('Server ID')
                            ->default(fn($record) => $record->server_games),

                        Forms\Components\Placeholder::make('provider')
                            ->label('Provider (Gagal)')
                            ->content(fn($record) => ucfirst($record->provider ?? 'Tidak diketahui')),
                    ])
                    ->action(function (array $data, Order $record) {
                        try {
                            $record->update([
                                'id_games'     => $data['id_games'],
                                'server_games' => $data['server_games'],
                            ]);

                            $provider = strtolower(trim($record->provider ?? ''));
                            $providerName = ucfirst($provider);

                            Log::info("🔁 [RETRY] Order {$record->order_id} dijalankan ulang via {$providerName}");

                            switch ($provider) {
                                case 'moogold':
                                    app(\App\Services\MoogoldService::class)->process($record);
                                    $providerName = 'MooGold';
                                    break;

                                case 'vipreseller':
                                case 'vip':
                                    app(\App\Services\VipResellerService::class)->process($record);
                                    $providerName = 'VipReseller';
                                    break;

                                case 'excellstore':
                                    $record->update([
                                        'buy_status' => 'Proses',
                                        'df_message' => 'Retry dikirim ke ExcellStore...',
                                    ]);
                                    app(\App\Services\ExcellStoreService::class)->retry($record);
                                    $providerName = 'ExcellStore';
                                    break;

                                case 'digiflazz':
                                    $retryRefId = $record->order_id . '-RETRY-' . now()->format('His');
                                    $record->update(['ref_id' => $retryRefId]);
                                    app(\App\Services\DigiflazzService::class)->process($record);
                                    $providerName = 'Digiflazz';
                                    break;

                                case 'yigames':
                                    $record->update([
                                        'buy_status' => 'Proses',
                                        'df_message' => 'Retry dikirim ke YIGAMES...',
                                    ]);

                                    app(\App\Services\YigamesService::class)->process($record);
                                    $providerName = 'YIGAMES';
                                    break;
                                case 'tokovoucher':
                                    $record->update([
                                        'buy_status' => 'Proses',
                                        'df_message' => 'Retry dikirim ke Tokovoucher...',
                                    ]);

                                    app(\App\Services\TokovoucherService::class)->retry($record);

                                    $providerName = 'Tokovoucher';
                                    break;

                                case 'gamezone':
                                    $record->update([
                                        'buy_status' => 'Proses',
                                        'df_message' => 'Retry dikirim ke GamezoneShop...',
                                    ]);
                                    app(\App\Services\GamezoneService::class)->process($record);
                                    $providerName = 'GamezoneShop';
                                    break;

                                default:
                                    Log::warning("⚠️ [RETRY] Provider {$provider} tidak dikenali, tidak dikirim ulang.");
                                    Notification::make()
                                        ->title('Provider tidak dikenali.')
                                        ->body("Order {$record->order_id} gagal retry karena provider '{$provider}' tidak dikenali.")
                                        ->danger()
                                        ->send();
                                    return;
                            }

                            Notification::make()
                                ->title("Retry berhasil ke {$providerName}.")
                                ->body("Order {$record->order_id} dikirim ulang ke provider {$providerName}.")
                                ->success()
                                ->send();
                        } catch (\Throwable $e) {
                            Notification::make()
                                ->title("Retry gagal di {$providerName}")
                                ->body($e->getMessage())
                                ->danger()
                                ->send();

                            Log::error("❌ [RETRY] {$providerName} gagal: " . $e->getMessage());
                        }
                    }),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListFailedOrders::route('/'),
            'create' => Pages\CreateFailedOrder::route('/create'),
            'edit' => Pages\EditFailedOrder::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('payment_status', 'PAID')
            ->where('buy_status', 'Gagal');
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) \App\Models\Order::where('buy_status', 'Gagal')->count();
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }
}
