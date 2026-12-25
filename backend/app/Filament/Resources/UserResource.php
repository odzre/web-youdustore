<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UserResource\Pages;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Actions\Action;
use Filament\Tables\Actions\BulkAction;
use Filament\Notifications\Notification;
use Illuminate\Support\Collection;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $pluralModelLabel = 'User';
    protected static ?string $navigationLabel = 'User';
    protected static ?string $navigationIcon = 'heroicon-o-user-circle';
    protected static ?string $navigationGroup = 'User Management';

    public static function form(Form $form): Form
    {
        $currency = appCurrency(); // ambil dari settings

        return $form
            ->schema([

                Forms\Components\TextInput::make('name')
                    ->required()
                    ->maxLength(191),

                Forms\Components\TextInput::make('email')
                    ->email()
                    ->required()
                    ->maxLength(191),

                Forms\Components\TextInput::make('phone_number')
                    ->label('Nomor HP (kode negara)')
                    ->placeholder('6281234567890')
                    ->helperText('Gunakan format internasional tanpa +, contoh: 6282277113307')
                    ->maxLength(20)
                    ->regex('/^[0-9]{9,15}$/')
                    ->tel(),

                Forms\Components\TextInput::make('saldo')
                    ->label("Saldo ($currency)")
                    ->numeric()
                    ->required()
                     ->readOnly()
                    ->default(0)
                    ->helperText('Total saldo user yang tersimpan di sistem.'),

                Forms\Components\Select::make('status')
                    ->label('Status Akun')
                    ->options([
                        'Active' => 'Active',
                        'Inactive' => 'Inactive',
                        'Banned' => 'Banned',
                    ])
                    ->required()
                    ->default('Active'),

                Forms\Components\Select::make('role')
                    ->options([
                        'basic' => 'Basic',
                        'gold' => 'Gold',
                        'platinum' => 'Platinum',
                        'reseller' => 'Reseller',
                        'seller' => 'Seller',
                        'admin' => 'Admin',
                    ])
                    ->required(),

                Forms\Components\TextInput::make('apikey')
                    ->label('API Key')
                    ->password()
                    ->revealable()
                    ->disabled()
                    ->dehydrated(false)
                    ->readOnly()
                    ->extraInputAttributes(['readonly' => true]),

                Forms\Components\TextInput::make('password')
                    ->password()
                    ->maxLength(191)
                    ->dehydrated(fn($state) => filled($state)),

                Forms\Components\TextInput::make('passwordConfirmation')
                    ->label('Konfirmasi Password')
                    ->password()
                    ->maxLength(191)
                    ->dehydrated(false)
                    ->same('password'),

                Forms\Components\Fieldset::make('Two-Factor Authentication')
                    ->schema([
                        Forms\Components\TextInput::make('two_factor_secret')
                            ->label('2FA Secret')
                            ->disabled()
                            ->dehydrated(false),

                        Forms\Components\Textarea::make('two_factor_recovery_codes')
                            ->label('Recovery Codes')
                            ->disabled()
                            ->dehydrated(false)
                            ->rows(3),

                        Forms\Components\DateTimePicker::make('two_factor_confirmed_at')
                            ->label('Confirmed At')
                            ->disabled()
                            ->dehydrated(false),
                    ])
                    ->visible(fn($record) => $record?->role === 'admin'),

                Forms\Components\Actions::make([
                    Forms\Components\Actions\Action::make('reset2fa')
                        ->label('Reset 2FA')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->icon('heroicon-o-shield-exclamation')
                        ->action(function (User $record, $livewire) {
                            $record->update([
                                'two_factor_secret' => null,
                                'two_factor_recovery_codes' => null,
                                'two_factor_confirmed_at' => null,
                            ]);

                            if (method_exists($record, 'passkeys')) {
                                $record->passkeys()->delete();
                            }

                            $livewire->dispatchFormEvent('refresh');
                        }),
                ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->searchable(),
                Tables\Columns\TextColumn::make('email')->searchable(),
                Tables\Columns\TextColumn::make('role')->searchable(),

                Tables\Columns\TextColumn::make('saldo')
                    ->label('Saldo')
                    ->formatStateUsing(function ($state) {
                        $currency = appCurrency();
                        return number_format($state, 0, ',', '.') . " " . $currency;
                    })
                    ->sortable(),

                Tables\Columns\BadgeColumn::make('status')
                    ->label('Status')
                    ->colors([
                        'success' => 'Active',
                        'warning' => 'Inactive',
                        'danger'  => 'Banned',
                    ])
                    ->sortable(),

                Tables\Columns\TextColumn::make('phone_number')
                    ->label('Nomor HP')
                    ->sortable()
                    ->searchable(),

                Tables\Columns\IconColumn::make('two_factor_confirmed_at')
                    ->label('2FA Active')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle'),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Created At')
                    ->dateTime()
                    ->sortable(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),

                Action::make('banUser')
                    ->label('Ban / Suspend')
                    ->icon('heroicon-o-no-symbol')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Ban akun ini?')
                    ->modalDescription('User tidak bisa login, saldo tidak bisa dipakai, dan semua transaksi akan ditolak. Semua sesi login aktif akan dicabut.')
                    ->visible(fn (User $record) => strcasecmp((string) $record->status, 'Banned') !== 0 && $record->id !== auth()->id())
                    ->action(function (User $record) {
                        $record->update(['status' => 'Banned']);
                        \App\Models\UserLogin::where('user_id', $record->id)->delete();

                        Notification::make()
                            ->title('Akun dibanned & semua sesi dicabut')
                            ->success()
                            ->send();
                    }),

                Action::make('unbanUser')
                    ->label('Unban')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Aktifkan kembali akun ini?')
                    ->visible(fn (User $record) => strcasecmp((string) $record->status, 'Banned') === 0)
                    ->action(function (User $record) {
                        $record->update(['status' => 'Active']);

                        Notification::make()
                            ->title('Akun diaktifkan kembali')
                            ->success()
                            ->send();
                    }),

                Action::make('reset2fa')
                    ->label('Reset 2FA')
                    ->requiresConfirmation()
                    ->color('danger')
                    ->icon('heroicon-o-shield-exclamation')
                    ->action(function (User $record) {
                        $record->update([
                            'two_factor_secret' => null,
                            'two_factor_recovery_codes' => null,
                            'two_factor_confirmed_at' => null,
                        ]);

                        if (method_exists($record, 'passkeys')) {
                            $record->passkeys()->delete();
                        }
                    })
                    ->visible(fn(User $record) => $record->role === 'admin'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    BulkAction::make('banUsers')
                        ->label('Ban terpilih')
                        ->icon('heroicon-o-no-symbol')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->modalHeading('Ban semua akun terpilih?')
                        ->modalDescription('Semua akun terpilih akan di-suspend dan sesi login aktifnya dicabut.')
                        ->action(function (Collection $records) {
                            $count = 0;
                            foreach ($records as $record) {
                                if ($record->id === auth()->id()) {
                                    continue;
                                }
                                $record->update(['status' => 'Banned']);
                                \App\Models\UserLogin::where('user_id', $record->id)->delete();
                                $count++;
                            }

                            Notification::make()
                                ->title($count . ' akun dibanned')
                                ->success()
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),

                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }
}
