<?php

namespace App\Filament\Resources;

use App\Models\User;
use App\Models\SaldoLog;
use App\Models\Deposit;
use App\Models\Setting;
use Filament\Forms as Forms;
use Filament\Tables as Tables;
use Filament\Resources\Resource;
use Filament\Notifications\Notification;
use App\Filament\Resources\UserSaldoResource\Pages;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Actions\Action;
use Illuminate\Support\Facades\Auth;


class UserSaldoResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-currency-dollar';
    protected static ?string $navigationLabel = 'Add/Reduce Balance';
    protected static ?string $navigationGroup = 'User Management';

    public static function canViewAny(): bool
    {
        $user = Auth::user();
        return $user?->role === 'admin';
    }

    public static function form(Forms\Form $form): Forms\Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('email')
                ->label('User Email')
                ->email()
                ->required()
                ->autocomplete(false),

            Forms\Components\TextInput::make('saldo')
                ->label('Balance (IDR)')
                ->numeric()
                ->default(0)
                ->disabled(),
        ]);
    }

    public static function table(Tables\Table $table): Tables\Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')->sortable(),
                Tables\Columns\TextColumn::make('name')->label('Name')->searchable(),
                Tables\Columns\TextColumn::make('email')->label('Email')->searchable(),
                Tables\Columns\TextColumn::make('role')->label('Role')->badge(),
                Tables\Columns\TextColumn::make('saldo')
                    ->label('Balance')
                    ->formatStateUsing(fn($state) => 'IDR ' . number_format($state, 0, ',', '.')),
                Tables\Columns\TextColumn::make('created_at')->label('Created At')->dateTime(),
            ])
            ->actions([
                // 🔹 Tambah Saldo Manual oleh Admin
                Action::make('tambah_saldo')
                    ->label('Add Balance')
                    ->icon('heroicon-o-arrow-up-circle')
                    ->color('success')
                    ->button()
                    ->form([
                        TextInput::make('saldo')
                            ->label('Amount to Add')
                            ->numeric()
                            ->required(),
                        TextInput::make('description')
                            ->label('Description')
                            ->maxLength(255)
                            ->default('Balance added manually by admin'),
                    ])
                    ->action(function (User $record, array $data) {
                        $amountBefore = $record->saldo;
                        $amountAfter  = $amountBefore + $data['saldo'];

                        // 🧾 Generate nomor invoice (order_id)
                        $prefix = Setting::where('key', 'general.order_prefix')->value('value') ?? 'NVD';
                        $orderId = strtoupper($prefix) . 'ADM' . now()->format('dmyHis') . rand(100, 999);

                        // ✅ Update saldo user
                        $record->update(['saldo' => $amountAfter]);

                        // 🧩 Catat log saldo (pakai order_id)
                        SaldoLog::create([
                            'user_id'       => $record->id,
                            'type'          => 'credit',
                            'amount'        => $data['saldo'],
                            'description'   => $data['description'],
                            'amount_before' => $amountBefore,
                            'amount_after'  => $amountAfter,
                            'order_id'      => $orderId,
                        ]);

                        // 💾 Simpan juga ke tabel Deposit (riwayat deposit)
                        Deposit::create([
                            'user_id' => $record->id,
                            'payment_method_id' => null,
                            'invoice_number' => $orderId,
                            'payment_name' => 'Admin Manual Topup',
                            'payment_method' => 'MANUAL_ADMIN',
                            'payment_status' => 'PAID',
                            'status_desc' => 'Saldo ditambah manual oleh admin',
                            'amount' => $data['saldo'],
                            'fee' => 0,
                            'total_amount' => $data['saldo'],
                            'expired_at' => now(),
                            'payment_instructions' => [],
                        ]);

                        Notification::make()
                            ->title("Balance successfully added. Order ID: {$orderId}")
                            ->success()
                            ->send();
                    }),

                // 🔻 Kurangi Saldo Manual oleh Admin
                Action::make('kurangi_saldo')
                    ->label('Reduce Balance')
                    ->icon('heroicon-o-arrow-down-circle')
                    ->color('danger')
                    ->button()
                    ->form([
                        TextInput::make('saldo')
                            ->label('Amount to Reduce')
                            ->numeric()
                            ->required(),
                        TextInput::make('description')
                            ->label('Description')
                            ->maxLength(255)
                            ->default('Balance deducted manually by admin'),
                    ])
                    ->action(function (User $record, array $data) {
                        $amountBefore = $record->saldo;

                        if ($amountBefore < $data['saldo']) {
                            Notification::make()
                                ->title("Insufficient balance.")
                                ->danger()
                                ->send();
                            return;
                        }

                        $amountAfter = $amountBefore - $data['saldo'];

                        // 🧾 Generate nomor invoice (order_id)
                        $prefix = Setting::where('key', 'general.order_prefix')->value('value') ?? 'NVD';
                        $orderId = strtoupper($prefix) . 'DEPO' . now()->format('dmyHis') . rand(100, 999);

                        // ✅ Update saldo user
                        $record->update(['saldo' => $amountAfter]);

                        // 🧩 Log saldo (pakai order_id)
                        SaldoLog::create([
                            'user_id'       => $record->id,
                            'type'          => 'debit',
                            'amount'        => $data['saldo'],
                            'description'   => $data['description'],
                            'amount_before' => $amountBefore,
                            'amount_after'  => $amountAfter,
                            'order_id'      => $orderId,
                        ]);



                        Notification::make()
                            ->title("Balance successfully deducted. Order ID: {$orderId}")
                            ->success()
                            ->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUserSaldos::route('/'),
        ];
    }
}
