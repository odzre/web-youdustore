<?php

namespace App\Filament\Resources;

use App\Filament\Resources\DepositResource\Pages;
use App\Models\Deposit;
use App\Models\SaldoLog;
use Filament\Forms;
use Filament\Tables;
use Filament\Resources\Resource;
use Filament\Tables\Actions\Action;
use Filament\Notifications\Notification;

class DepositResource extends Resource
{
    protected static ?string $model = Deposit::class;

    protected static ?string $navigationIcon = 'heroicon-o-banknotes';
    protected static ?string $navigationGroup = 'User Management';
    protected static ?string $navigationLabel = 'User Deposits';
    protected static ?string $pluralModelLabel = 'Deposits';
    protected static ?string $modelLabel = 'Deposit';

    public static function table(Tables\Table $table): Tables\Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('invoice_number')
                    ->label('Invoice')
                    ->searchable(),

                Tables\Columns\TextColumn::make('user.email')
                    ->label('User Email')
                    ->sortable()
                    ->searchable(),

                Tables\Columns\TextColumn::make('payment_name')
                    ->label('Payment Name')
                    ->sortable(),

                Tables\Columns\BadgeColumn::make('payment_status')
                    ->colors([
                        'warning' => 'UNPAID',
                        'success' => 'PAID',
                        'danger'  => 'FAILED',
                        'gray'    => 'EXPIRED',
                    ])
                    ->label('Status'),

                Tables\Columns\TextColumn::make('amount')
                    ->label('Amount')
                    ->formatStateUsing(fn($state) => 'Rp ' . number_format($state, 0, ',', '.')),

                Tables\Columns\TextColumn::make('total_amount')
                    ->label('Total')
                    ->formatStateUsing(fn($state) => 'Rp ' . number_format($state, 0, ',', '.')),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Created At')
                    ->dateTime('d M Y H:i'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('payment_status')
                    ->options([
                        'UNPAID'  => 'Unpaid',
                        'PAID'    => 'Paid',
                        'FAILED'  => 'Failed',
                        'EXPIRED' => 'Expired',
                    ])
                    ->label('Status Pembayaran'),
            ])
            ->defaultSort('id', 'desc')

            // ✅ Aksi tunggal: konfirmasi deposit manual
            ->actions([
                Action::make('confirm')
                    ->label('Konfirmasi Pembayaran')
                    ->button()
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(
                        fn(Deposit $record) =>
                        $record->payment_status === 'UNPAID' &&
                            $record->paymentMethod?->provider === 'manual'
                    )
                    ->action(function (Deposit $record) {
                        $user = $record->user;

                        // Saldo sebelum
                        $before = $user->saldo ?? 0;

                        // Tambah saldo (tanpa fee)
                        $user->increment('saldo', $record->amount);

                        // Saldo sesudah
                        $after = $user->saldo;

                        // Catat log saldo
                        SaldoLog::create([
                            'user_id'       => $user->id,
                            'type'          => 'credit',
                            'amount'        => $record->amount,
                            'amount_before' => $before,
                            'amount_after'  => $after,
                            'description'   => 'Deposit manual dikonfirmasi admin',
                            'order_id'      => $record->invoice_number,
                        ]);

                        // Update status deposit
                        $record->update([
                            'payment_status' => 'PAID',
                            'status_desc'    => 'Pembayaran manual dikonfirmasi admin',
                        ]);

                        Notification::make()
                            ->title('Deposit manual berhasil dikonfirmasi!')
                            ->success()
                            ->send();
                    }),
            ])

            // ✅ Bulk Action: hapus banyak sekaligus
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make()
                    ->label('Hapus yang dipilih')
                    ->requiresConfirmation()
                    ->modalHeading('Hapus Deposit Terpilih')
                    ->modalSubheading('Apakah kamu yakin ingin menghapus semua deposit yang dipilih? Tindakan ini tidak dapat dibatalkan.')
                    ->color('danger')
                    ->before(function ($records) {
                        // Batasi hanya bisa hapus deposit UNPAID
                        $invalid = $records->filter(fn($r) => $r->payment_status !== 'UNPAID');
                        if ($invalid->count() > 0) {
                            Notification::make()
                                ->title('Beberapa deposit tidak bisa dihapus karena sudah dibayar.')
                                ->danger()
                                ->send();

                            // Batalkan penghapusan
                            return false;
                        }
                    })
                    ->successNotificationTitle('Deposit berhasil dihapus!'),
            ]);
    }

    public static function form(Forms\Form $form): Forms\Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('invoice_number')->disabled(),

                Forms\Components\Select::make('user_id')
                    ->relationship('user', 'email')
                    ->searchable()
                    ->label('User')
                    ->disabled(),

                Forms\Components\TextInput::make('payment_name')->disabled(),
                Forms\Components\TextInput::make('payment_method')->disabled(),
                Forms\Components\TextInput::make('payment_status')->disabled(),

                Forms\Components\TextInput::make('amount')->numeric()->disabled(),
                Forms\Components\TextInput::make('fee')->numeric()->disabled(),
                Forms\Components\TextInput::make('total_amount')->numeric()->disabled(),

                Forms\Components\Textarea::make('payment_instructions')
                    ->label('Payment Instructions')
                    ->rows(4)
                    ->disabled(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDeposits::route('/'),
            'view'  => Pages\ViewDeposit::route('/{record}'),
        ];
    }
}
