<?php

namespace App\Filament\Resources;

use App\Filament\Resources\OrderResource\Pages;
use App\Filament\Resources\OrderResource\RelationManagers;
use App\Models\Order;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\Filter;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static ?string $navigationLabel = 'Order';
    protected static ?string $pluralModelLabel = 'Daftar Order';

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-list';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('order_id')->disabled(),
                Forms\Components\TextInput::make('ref_id')->disabled(),
                Forms\Components\TextInput::make('provider')->disabled(),
                Forms\Components\TextInput::make('games')->disabled(),
                Forms\Components\TextInput::make('product')->disabled(),
                Forms\Components\TextInput::make('code_product')->disabled(),
                Forms\Components\TextInput::make('id_games')->disabled(),
                Forms\Components\TextInput::make('server_games')->disabled(),
                Forms\Components\Textarea::make('order_inputs')
                    ->label('Data Inputan')
                    ->rows(5)
                    ->disabled()
                    ->formatStateUsing(
                        fn($state) => $state
                            ? collect(is_array($state) ? $state : json_decode($state, true))
                            ->map(fn($v, $k) => ucfirst($k) . ': ' . $v)
                            ->implode("\n")
                            : '-'
                    ),
                Forms\Components\TextInput::make('nickname')->disabled(),
                Forms\Components\TextInput::make('email')->disabled(),
                Forms\Components\TextInput::make('whatsapp')->disabled(),
                Forms\Components\TextInput::make('code_voucher')->disabled(),
                Forms\Components\TextInput::make('price')->disabled(),
                Forms\Components\TextInput::make('quantity')
                    ->label('Jumlah')
                    ->disabled(),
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
                        'REFUNDED' => 'REFUNDED',
                    ])
                    ->required(),

                Forms\Components\Select::make('buy_status')
                    ->options([
                        'Sukses' => 'Sukses',
                        'Pending' => 'Pending',
                        'Proses' => 'Proses',
                        'Gagal' => 'Gagal',
                        'Batal' => 'Batal',
                    ])
                    ->required(),

                Forms\Components\Textarea::make('serial_number')
                    ->label('Serial Number')
                    ->rows(5),

                Forms\Components\Textarea::make('df_message')
                    ->label('Default Message')
                    ->disabled()
                    ->formatStateUsing(
                        fn($state) =>
                        str_replace([', ', ','], "\n", $state ?? '-')
                    ),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->paginated([25, 50, 100])
            ->defaultPaginationPageOption(25)
            ->columns([
                Tables\Columns\TextColumn::make('order_id')
                    ->searchable(),
                Tables\Columns\TextColumn::make('ref_id')
                    ->label('Ref ID')->searchable(),
                Tables\Columns\TextColumn::make('email')
                    ->label('Email')
                    ->searchable(),
                Tables\Columns\TextColumn::make('provider')
                    ->label('Provider')->searchable(),
                Tables\Columns\TextColumn::make('games')
                    ->searchable(),
                Tables\Columns\TextColumn::make('product')
                    ->searchable(),
                Tables\Columns\TextColumn::make('quantity')
                    ->label('Qty')
                    ->sortable()
                    ->alignCenter(),
                Tables\Columns\TextColumn::make('price')
                    ->label('Harga')
                    ->formatStateUsing(function ($record) {
                        $currency = $record->currency ?? 'IDR'; // ambil dari kolom currency (nanti kita tambahkan)
                        $symbol = $currency === 'MYR' ? 'RM' : 'Rp';
                        return $symbol . ' ' . number_format($record->price, 0, ',', '.');
                    })
                    ->sortable(),
                Tables\Columns\TextColumn::make('discount_price')
                    ->money('IDR')
                    ->sortable(),
                Tables\Columns\TextColumn::make('profit')
                    ->money('IDR')
                    ->sortable(),
                Tables\Columns\TextColumn::make('total_price')
                    ->label('Total Bayar')
                    ->formatStateUsing(function ($record) {
                        $currency = $record->currency ?? 'IDR';
                        $symbol = $currency === 'MYR' ? 'RM' : 'Rp';
                        return $symbol . ' ' . number_format($record->total_price, 0, ',', '.');
                    })
                    ->sortable(),

                Tables\Columns\TextColumn::make('id_games')
                    ->searchable(),
                Tables\Columns\TextColumn::make('server_games')
                    ->searchable(),
                Tables\Columns\TextColumn::make('whatsapp')
                    ->searchable(),
                Tables\Columns\TextColumn::make('payment_name')
                    ->searchable(),
                Tables\Columns\TextColumn::make('payment_status')
                    ->label('Status Pembayaran')
                    ->badge()
                    ->color(fn($state) => match ($state) {
                        'UNPAID' => 'warning',
                        'PAID' => 'success',
                        'FAILED' => 'danger',
                        'EXPIRED' => 'danger',
                        'REFUNDED' => 'info',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('buy_status')
                    ->label('Status Pembelian')
                    ->badge()
                    ->color(fn($state) => match ($state) {
                        'Pending' => 'warning',
                        'Sukses' => 'success',
                        'Proses' => 'info',
                        'Batal' => 'danger',
                        'Gagal' => 'orange',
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
            ->filters([
                // Filter Buy Status
                SelectFilter::make('buy_status')
                    ->label('Status Pembelian')
                    ->options([
                        'Pending' => 'Pending',
                        'Sukses' => 'Sukses',
                        'Proses' => 'Proses',
                        'Batal' => 'Batal',
                        'Gagal' => 'Gagal',
                    ])
                    ->default(null)
                    ->attribute('buy_status'),

                // Filter Payment Status
                SelectFilter::make('payment_status')
                    ->label('Status Pembayaran')
                    ->options([
                        'UNPAID' => 'UNPAID',
                        'PAID' => 'PAID',
                        'FAILED' => 'FAILED',
                        'EXPIRED' => 'EXPIRED',
                        'REFUNDED' => 'REFUNDED',
                    ])
                    ->default(null)
                    ->attribute('payment_status'),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('refundSaldo')
                    ->label('Refund Saldo')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(function ($record) {
                        return
                            $record->user_id !== null &&
                            $record->payment_status === 'PAID' &&
                            in_array($record->buy_status, ['Gagal', 'Batal']);
                    })

                    ->action(function ($record) {

                        if ($record->payment_status === 'REFUNDED') {
                            throw new \Exception('Order ini sudah direfund.');
                        }


                        $user = $record->user;

                        if (!$user) {
                            throw new \Exception('User tidak ditemukan');
                        }

                        // Cegah double refund
                        $alreadyRefunded = \App\Models\SaldoLog::where('order_id', $record->order_id)
                            ->where('type', 'credit')
                            ->exists();

                        if ($alreadyRefunded) {
                            throw new \Exception('Order ini sudah pernah direfund sebelumnya.');
                        }

                        $before = $user->saldo;
                        $after  = $before + $record->total_price;

                        $user->update([
                            'saldo' => $after
                        ]);

                        $isSaldo = strtolower($record->payment_method) === 'saldo';
                        $description = $isSaldo
                            ? 'Refund saldo manual melalui panel admin'
                            : 'Refund ke saldo (kompensasi ' . $record->payment_name . ') via admin';

                        \App\Models\SaldoLog::create([
                            'user_id'       => $user->id,
                            'order_id'      => $record->order_id,
                            'type'          => 'credit',
                            'amount'        => $record->total_price,
                            'amount_before' => $before,
                            'amount_after'  => $after,
                            'description'   => $description,
                        ]);

                        // Ubah status payment
                        $record->update([
                            'payment_status' => 'REFUNDED',
                            'df_message'     => 'Refund manual dari admin (' . $record->payment_name . ')',
                        ]);
                    })
                    ->icon('heroicon-o-arrow-uturn-left'),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) \App\Models\Order::where('buy_status', 'Sukses')
            ->count();
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'success';
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOrders::route('/'),
            'edit' => Pages\EditOrder::route('/{record}/edit'),
        ];
    }
}
