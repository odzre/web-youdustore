<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Outerweb\Settings\Models\Setting;

class ResellerManagement extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-user-group';
    protected static ?string $navigationLabel = 'Reseller Management';
    protected static ?string $navigationGroup = 'Manajemen Website';
    protected static ?string $title = 'Reseller Management';
    protected static string $view = 'filament.pages.reseller-management';
    protected static ?int $navigationSort = 99;

    public array $allowedRoles = [];

    // Auto role settings
    public bool $autoRoleGoldEnabled = false;
    public ?string $autoRoleGoldMinDeposit = '500000';

    public bool $autoRolePlatinumEnabled = false;
    public ?string $autoRolePlatinumMinDeposit = '1000000';

    public bool $autoRoleResellerEnabled = false;
    public ?string $autoRoleResellerMinDeposit = '1500000';

    public function mount(): void
    {
        $saved = Setting::where('key', 'reseller.allowed_roles')->value('value');
        $this->allowedRoles = $saved ? array_map('trim', explode(',', $saved)) : ['reseller', 'admin'];

        // Load auto role settings
        $this->autoRoleGoldEnabled = (bool) Setting::where('key', 'reseller.auto_role_gold_enabled')->value('value');
        $this->autoRoleGoldMinDeposit = Setting::where('key', 'reseller.auto_role_gold_min_deposit')->value('value') ?? '500000';

        $this->autoRolePlatinumEnabled = (bool) Setting::where('key', 'reseller.auto_role_platinum_enabled')->value('value');
        $this->autoRolePlatinumMinDeposit = Setting::where('key', 'reseller.auto_role_platinum_min_deposit')->value('value') ?? '1000000';

        $this->autoRoleResellerEnabled = (bool) Setting::where('key', 'reseller.auto_role_reseller_enabled')->value('value');
        $this->autoRoleResellerMinDeposit = Setting::where('key', 'reseller.auto_role_reseller_min_deposit')->value('value') ?? '1500000';
    }

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Pengaturan Akses Reseller Dashboard')
                ->description('Pilih role yang diizinkan mengakses dashboard reseller di /reseller')
                ->icon('heroicon-o-shield-check')
                ->schema([
                    Forms\Components\CheckboxList::make('allowedRoles')
                        ->label('Role yang Diizinkan')
                        ->options([
                            'admin'    => 'Admin',
                            'reseller' => 'Reseller',
                            'seller'   => 'Seller',
                            'platinum' => 'Platinum',
                            'gold'     => 'Gold',
                            'basic'    => 'Basic',
                        ])
                        ->columns(3)
                        ->helperText('Centang role yang boleh login ke dashboard reseller.'),
                ]),

            Forms\Components\Section::make('Auto Upgrade Role Berdasarkan Deposit')
                ->description('Otomatis upgrade role user saat total deposit mencapai batas tertentu.')
                ->icon('heroicon-o-arrow-trending-up')
                ->schema([

                    // GOLD
                    Forms\Components\Fieldset::make('Role Gold')
                        ->schema([
                            Forms\Components\Toggle::make('autoRoleGoldEnabled')
                                ->label('Aktifkan Auto Role Gold')
                                ->inline(false),
                            Forms\Components\TextInput::make('autoRoleGoldMinDeposit')
                                ->label('Minimum Total Deposit')
                                ->numeric()
                                ->prefix('Rp')
                                ->helperText('User akan otomatis menjadi Gold jika total deposit ≥ nominal ini.'),
                        ])->columns(2),

                    // PLATINUM
                    Forms\Components\Fieldset::make('Role Platinum')
                        ->schema([
                            Forms\Components\Toggle::make('autoRolePlatinumEnabled')
                                ->label('Aktifkan Auto Role Platinum')
                                ->inline(false),
                            Forms\Components\TextInput::make('autoRolePlatinumMinDeposit')
                                ->label('Minimum Total Deposit')
                                ->numeric()
                                ->prefix('Rp')
                                ->helperText('User akan otomatis menjadi Platinum jika total deposit ≥ nominal ini.'),
                        ])->columns(2),

                    // RESELLER
                    Forms\Components\Fieldset::make('Role Reseller')
                        ->schema([
                            Forms\Components\Toggle::make('autoRoleResellerEnabled')
                                ->label('Aktifkan Auto Role Reseller')
                                ->inline(false),
                            Forms\Components\TextInput::make('autoRoleResellerMinDeposit')
                                ->label('Minimum Total Deposit')
                                ->numeric()
                                ->prefix('Rp')
                                ->helperText('User akan otomatis menjadi Reseller jika total deposit ≥ nominal ini.'),
                        ])->columns(2),

                ]),
        ]);
    }

    public function save(): void
    {
        $roles = $this->allowedRoles;

        if (empty($roles)) {
            Notification::make()
                ->title('Minimal pilih 1 role!')
                ->danger()
                ->send();
            return;
        }

        // Save allowed roles
        Setting::updateOrCreate(['key' => 'reseller.allowed_roles'], ['value' => implode(',', $roles)]);

        // Save auto role settings
        Setting::updateOrCreate(['key' => 'reseller.auto_role_gold_enabled'], ['value' => $this->autoRoleGoldEnabled ? '1' : '0']);
        Setting::updateOrCreate(['key' => 'reseller.auto_role_gold_min_deposit'], ['value' => $this->autoRoleGoldMinDeposit]);

        Setting::updateOrCreate(['key' => 'reseller.auto_role_platinum_enabled'], ['value' => $this->autoRolePlatinumEnabled ? '1' : '0']);
        Setting::updateOrCreate(['key' => 'reseller.auto_role_platinum_min_deposit'], ['value' => $this->autoRolePlatinumMinDeposit]);

        Setting::updateOrCreate(['key' => 'reseller.auto_role_reseller_enabled'], ['value' => $this->autoRoleResellerEnabled ? '1' : '0']);
        Setting::updateOrCreate(['key' => 'reseller.auto_role_reseller_min_deposit'], ['value' => $this->autoRoleResellerMinDeposit]);

        Notification::make()
            ->title('Berhasil disimpan!')
            ->body('Semua pengaturan reseller berhasil disimpan.')
            ->success()
            ->send();
    }
}
