<?php

namespace App\Filament\Resources;

use App\Filament\Resources\DigiflazzSellerOrderResource\Pages;
use App\Models\DigiflazzSellerOrder;
use App\Services\ResendReportService;
use Filament\Notifications\Notification;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Actions\ActionGroup;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Support\Facades\Log;

class DigiflazzSellerOrderResource extends Resource
{
    protected static ?string $model = DigiflazzSellerOrder::class;

    protected static ?string $navigationIcon = 'heroicon-o-currency-dollar';
    protected static ?string $navigationLabel = 'Order';
    protected static ?string $pluralLabel = 'Seller Digiflazz Order';
    protected static ?string $navigationGroup = 'Manajemen Seller Digiflazz';


    public static function shouldRegisterNavigation(): bool
    {
        return filter_var(config('services.providers.digiflazzSeller'), FILTER_VALIDATE_BOOLEAN);
    }


    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('ref_id')->disabled(),
            Forms\Components\TextInput::make('serial_number')->disabled(),
            Forms\Components\TextInput::make('product')->disabled(),
            Forms\Components\TextInput::make('code_product')->disabled(),
            Forms\Components\TextInput::make('type')->disabled(),
            Forms\Components\TextInput::make('username')->disabled(),
            Forms\Components\TextInput::make('target')->disabled(),
            Forms\Components\TextInput::make('zone')->disabled(),
            Forms\Components\Select::make('buy_status')
                ->label('Status Pembelian')
                ->options([
                    'Pending' => 'Pending',
                    'Proses'  => 'Proses',
                    'Sukses'  => 'Sukses',
                    'Gagal'   => 'Gagal',
                ])

                ->required(),
            Forms\Components\Textarea::make('note'),
            Forms\Components\Textarea::make('df_message')->label('Message')->disabled(),
            Forms\Components\TextInput::make('created_at')->disabled(),
            Forms\Components\TextInput::make('updated_at')->disabled(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('order_id')
                    ->label('Order ID')
                    ->searchable()
                    ->copyable()
                    ->copyMessage('Order ID berhasil disalin')
                    ->copyMessageDuration(1500),
                TextColumn::make('ref_id')->searchable(),
                TextColumn::make('created_at')
                    ->label('Dibuat Pada')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
                TextColumn::make('reference_number')
                    ->label('Reference Number')
                    ->searchable()
                    ->copyable()
                    ->copyMessage('Reference Number disalin')
                    ->copyMessageDuration(1500),
                TextColumn::make('product')->limit(25),
                TextColumn::make('code_product'),
                TextColumn::make('type'),
                TextColumn::make('username'),
                TextColumn::make('target'),
                TextColumn::make('zone'),

                TextColumn::make('seller_price')
                    ->label('Provider Price')
                    ->money('IDR')
                    ->color('gray'),

                TextColumn::make('price')
                    ->label('Selling Price')
                    ->money('IDR')
                    ->color('gray'),

                TextColumn::make('profit')
                    ->label('Profit')
                    ->state(fn($record) => (float)$record->price - (float)$record->seller_price)
                    ->formatStateUsing(fn($state) => is_numeric($state)
                        ? ($state < 0
                            ? '-IDR ' . number_format(abs($state), 0, ',', '.')
                            : 'IDR ' . number_format($state, 0, ',', '.'))
                        : '-')
                    ->color(fn($state) => is_numeric($state) && $state < 0 ? 'danger' : 'success'),

                Tables\Columns\BadgeColumn::make('buy_status')
                    ->label('Status')
                    ->colors([
                        'warning' => 'Pending',
                        'info'    => 'Proses',
                        'success' => 'Sukses',
                        'danger'  => 'Gagal',
                    ])

                    ->sortable(),
                TextColumn::make('serial_number')->searchable(),

            ])
            ->filters([
                SelectFilter::make('buy_status')
                    ->options([
                        'Pending' => 'Pending',
                        'Proses'  => 'Proses',
                        'Sukses'  => 'Sukses',
                        'Gagal'   => 'Gagal',
                    ]),
            ])
            ->actions([
                ActionGroup::make([
                    Tables\Actions\ViewAction::make(),
                    Tables\Actions\DeleteAction::make()
                        ->label('Hapus')
                        ->requiresConfirmation()
                        ->color('danger')
                        ->icon('heroicon-o-trash'),
                ]),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) DigiflazzSellerOrder::where('buy_status', 'Sukses')->count();
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'success';
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDigiflazzSellerOrders::route('/'),
            'edit'  => Pages\EditDigiflazzSellerOrder::route('/{record}/edit'),
        ];
    }
}
