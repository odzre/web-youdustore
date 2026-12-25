<?php

namespace App\Filament\Reseller\Pages;

use App\Models\Deposit;
use App\Models\PaymentMethod;
use App\Models\Setting;
use App\Services\TokopayService;
use App\Services\DuitkuService;
use App\Services\PayinService;
use App\Services\PayManualService;
use App\Services\GenspayService;
use App\Services\OdzrePayService;
use App\Services\NotificationService;
use Filament\Pages\Page;
use Filament\Notifications\Notification;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Illuminate\Support\Facades\Log;

class DepositSaldo extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $navigationIcon = 'heroicon-o-banknotes';
    protected static ?string $navigationLabel = 'Deposit Saldo';
    protected static ?string $title = 'Deposit Saldo';
    protected static string $view = 'filament.reseller.pages.deposit-saldo';
    protected static ?int $navigationSort = 6;

    // ── Step state: 'form' → 'confirm' → 'invoice' ──
    public string $step = 'form';

    public ?int $amount = null;
    public ?string $method_code = null;

    // Detail deposit aktif yang menunggu pembayaran (step invoice)
    public ?array $depositResult = null;

    public function mount(): void
    {
        // Kalau masih ada deposit UNPAID yang belum kedaluwarsa → langsung tampilkan invoice-nya
        $active = Deposit::where('user_id', auth()->id())
            ->where('payment_status', 'UNPAID')
            ->where('expired_at', '>', now())
            ->first();

        if ($active) {
            $this->loadActiveDeposit($active);
        }
    }

    /**
     * Daftar metode pembayaran aktif utk deposit.
     */
    public function getMethodsProperty(): array
    {
        return PaymentMethod::where('is_deposit', true)
            ->where('status', 1)
            ->orderBy('group')
            ->get()
            ->map(fn ($m) => [
                'id'           => $m->id,
                'code'         => $m->code,
                'name'         => $m->name,
                'images'       => $m->images ? asset('storage/' . ltrim($m->images, '/')) : null,
                'fee'          => (float) ($m->fee ?? 0),
                'fee_percent'  => (float) ($m->fee_percent ?? 0),
                'minimum'      => $m->minimum_amount ? (float) $m->minimum_amount : null,
                'maximum'      => $m->maximum_amount ? (float) $m->maximum_amount : null,
            ])
            ->toArray();
    }

    /**
     * Total bayar berdasarkan metode terpilih.
     */
    public function getTotalToPayProperty(): float
    {
        $base = (float) ($this->amount ?? 0);
        $method = $this->selectedMethod;

        if (!$method) {
            return $base;
        }

        $percentFee = floor(($method['fee_percent'] * $base) / 100);

        return $base + $method['fee'] + $percentFee;
    }

    public function getSelectedMethodProperty(): ?array
    {
        foreach ($this->methods as $m) {
            if ($m['code'] === $this->method_code) {
                return $m;
            }
        }

        return null;
    }

    /**
     * Step 1 → Step 2 (ringkasan konfirmasi).
     */
    public function continueToConfirm(): void
    {
        $user = auth()->user();

        if (empty($user->phone_number) || !preg_match('/^62[0-9]{8,13}$/', $user->phone_number)) {
            Notification::make()
                ->title('Nomor WhatsApp belum valid')
                ->body('Silakan lengkapi nomor WhatsApp (format 62xxxx) di profil Anda.')
                ->danger()
                ->send();
            return;
        }

        if (!$this->amount || $this->amount < 1000) {
            Notification::make()->title('Nominal deposit minimal Rp 1.000')->danger()->send();
            return;
        }

        if (!$this->method_code) {
            Notification::make()->title('Pilih metode pembayaran terlebih dahulu')->danger()->send();
            return;
        }

        $method = $this->selectedMethod;
        if (!$method) {
            Notification::make()->title('Metode pembayaran tidak ditemukan')->danger()->send();
            return;
        }

        if (!is_null($method['minimum']) && $this->amount < $method['minimum']) {
            Notification::make()->title('Minimal deposit Rp ' . number_format($method['minimum']))->danger()->send();
            return;
        }

        if (!is_null($method['maximum']) && $this->amount > $method['maximum']) {
            Notification::make()->title('Maksimal deposit Rp ' . number_format($method['maximum']))->danger()->send();
            return;
        }

        $this->step = 'confirm';
    }

    /**
     * Step 2 → buat deposit → Step 3 (invoice).
     */
    public function submit(): void
    {
        $user = auth()->user();

        if (empty($user->phone_number) || !preg_match('/^62[0-9]{8,13}$/', $user->phone_number)) {
            Notification::make()
                ->title('Nomor WhatsApp belum valid')
                ->body('Silakan lengkapi nomor WhatsApp (format 62xxxx) di profil Anda.')
                ->danger()
                ->send();
            return;
        }

        // Cek deposit aktif
        $activeDeposit = Deposit::where('user_id', $user->id)
            ->where('payment_status', 'UNPAID')
            ->where('expired_at', '>', now())
            ->first();

        if ($activeDeposit) {
            Notification::make()
                ->title('Masih ada deposit yang belum dibayar')
                ->body("Invoice: {$activeDeposit->invoice_number}")
                ->warning()
                ->send();
            $this->loadActiveDeposit($activeDeposit);
            return;
        }

        $method = PaymentMethod::where('code', $this->method_code)
            ->where('is_deposit', true)
            ->first();

        if (!$method) {
            Notification::make()->title('Metode pembayaran tidak ditemukan')->danger()->send();
            return;
        }

        $amount = (float) $this->amount;

        if (!is_null($method->minimum_amount) && $amount < $method->minimum_amount) {
            Notification::make()
                ->title('Minimal deposit Rp ' . number_format($method->minimum_amount))
                ->danger()->send();
            return;
        }

        if (!is_null($method->maximum_amount) && $amount > $method->maximum_amount) {
            Notification::make()
                ->title('Maksimal deposit Rp ' . number_format($method->maximum_amount))
                ->danger()->send();
            return;
        }

        $prefix = Setting::where('key', 'general.order_prefix')->value('value') ?? 'NVD';
        $invoice = strtoupper($prefix) . 'DEPO' . now()->format('dmyHis') . rand(100, 999);

        $feeFlat = (float) ($method->fee ?? 0);
        $feePercent = (float) ($method->fee_percent ?? 0);
        $percentFee = floor(($feePercent * $amount) / 100);
        $feeTotal = $feeFlat + $percentFee;
        $total = $amount + $feeTotal;

        try {
            $response = null;
            $statusDesc = 'Menunggu pembayaran manual';

            switch ($method->provider) {
                case 'tokopay':
                    $statusDesc = 'Menunggu pembayaran otomatis';
                    $response = app(TokopayService::class)->createTransaction(
                        orderId: $invoice,
                        final_price: $total,
                        channelCode: $method->code,
                        email: $user->email,
                        whatsapp: $user->phone_number,
                        productTitle: 'Deposit Saldo',
                        gameTitle: 'TOPUP_SALDO',
                        paymentName: $method->name
                    );
                    break;

                case 'duitku':
                    $statusDesc = 'Menunggu pembayaran otomatis';
                    $fakeProduct = (object)['title' => 'Deposit Saldo'];
                    $response = app(DuitkuService::class)->createTransaction(
                        $method, $invoice, $fakeProduct, (int) $total, $user->email, $user->phone_number
                    );
                    break;

                case 'payin':
                    $statusDesc = 'Menunggu pembayaran otomatis';
                    $expiredMinutes = (int) (Setting::where('key', 'payin.expired_minutes')->value('value') ?? 30);
                    $response = app(PayinService::class)->createTransaction(
                        $invoice,
                        (int) $total,
                        $expiredMinutes
                    );
                    break;

                case 'odzre_pay':
                    $statusDesc = 'Menunggu pembayaran otomatis';
                    $response = app(OdzrePayService::class)->createTransaction(
                        $invoice,
                        (int) $total,
                        $user->name,
                        $user->email,
                        $user->phone_number,
                        'Deposit Saldo Reseller'
                    );
                    // payment_code dari service = invoice (dipakai callback untuk cocokkan deposit),
                    // qr_string tersimpan di instructions untuk dirender jadi QR.
                    break;

                case 'genspay':
                    $statusDesc = 'Menunggu pembayaran otomatis';
                    $genspayMethod = ($method->type === 'Crypto') ? 'usdt_bsc' : 'qris';
                    $response = app(GenspayService::class)->createTransaction(
                        $invoice,
                        (int) $total,
                        $genspayMethod
                    );
                    break;

                case 'manual':
                    $fakeOrder = new \App\Models\Order([
                        'invoice_number' => $invoice,
                        'user_id' => $user->id,
                        'amount' => $amount,
                        'total_price' => $total,
                    ]);
                    $response = app(PayManualService::class)->createTransaction($fakeOrder, $method);
                    break;

                default:
                    Notification::make()->title('Provider tidak didukung')->danger()->send();
                    return;
            }

            if (!$response || !($response['success'] ?? false)) {
                Notification::make()
                    ->title('Gagal membuat deposit')
                    ->body($response['message'] ?? 'Unknown error')
                    ->danger()->send();
                return;
            }

            $data = $response['data'] ?? [];

            // Normalisasi payment_code (QR string / VA / URL / alamat)
            $paymentCode =
                $data['payment_code'] ??
                $data['qrString'] ??
                $data['vaNumber'] ??
                $data['paymentUrl'] ??
                $data['reference'] ??
                null;

            $instructions = !empty($data['payment_guide'])
                ? [['title' => 'Instruksi Pembayaran', 'steps' => is_array($data['payment_guide']) ? $data['payment_guide'] : explode("\n", $data['payment_guide'])]]
                : (!empty($data['instructions'])
                    ? (is_string($data['instructions'])
                        ? (json_decode($data['instructions'], true) ?: [['title' => 'Instruksi Pembayaran', 'steps' => [$data['instructions']]]])
                        : $data['instructions'])
                    : []);

            $expiredAt = match ($method->provider) {
                'genspay' => !empty($data['expired_time'])
                    ? now()->setTimestamp((int) $data['expired_time'])
                    : now()->addMinutes(60),
                'tokopay', 'duitku' => now()->addMinutes(60),
                'payin' => now()->addMinutes((int) (Setting::where('key', 'payin.expired_minutes')->value('value') ?? 30)),
                'odzre_pay' => !empty($data['expired_time'])
                    ? now()->setTimestamp((int) $data['expired_time'])
                    : now()->addMinutes(60),
                default => now()->addHours(24),
            };

            $deposit = Deposit::create([
                'user_id'              => $user->id,
                'payment_method_id'    => $method->id,
                'invoice_number'       => $invoice,
                'payment_name'         => $data['payment_name'] ?? $method->name,
                'payment_method'       => $method->code,
                'payment_code'         => $paymentCode,
                'payment_status'       => 'UNPAID',
                'status_desc'          => $statusDesc,
                'amount'               => $amount,
                'fee'                  => $feeTotal,
                'total_amount'         => $total,
                'expired_at'           => $expiredAt,
                'payment_instructions' => $instructions,
            ]);

            try {
                app(NotificationService::class)->depositPending($deposit);
            } catch (\Throwable $e) {
                Log::warning("Deposit WA notif gagal: " . $e->getMessage());
            }

            $this->depositResult = $this->buildInvoiceData($deposit);
            $this->step = 'invoice';

            $this->reset(['amount', 'method_code']);
        } catch (\Throwable $e) {
            Log::error("Reseller Deposit Error: " . $e->getMessage());
            Notification::make()
                ->title('Terjadi kesalahan')
                ->body($e->getMessage())
                ->danger()->send();
        }
    }

    /**
     * Polling status deposit aktif (wire:poll di blade).
     */
    public function refreshStatus(): void
    {
        if (!$this->depositResult) {
            return;
        }

        $deposit = Deposit::where('invoice_number', $this->depositResult['invoice'] ?? null)->first();

        if (!$deposit) {
            return;
        }

        if ($deposit->payment_status !== ($this->depositResult['status'] ?? null)) {
            $this->depositResult = $this->buildInvoiceData($deposit);

            if ($deposit->payment_status === 'PAID') {
                Notification::make()
                    ->title('Deposit diterima!')
                    ->body('Saldo kamu sudah ditambahkan.')
                    ->success()->send();
            }
        }
    }

    /**
     * Kembali ke form deposit baru.
     */
    public function newDeposit(): void
    {
        $this->reset(['depositResult']);
        $this->step = 'form';
        $this->mount();
    }

    private function loadActiveDeposit(Deposit $deposit): void
    {
        $this->depositResult = $this->buildInvoiceData($deposit);
        $this->step = 'invoice';
    }

private function buildInvoiceData(Deposit $deposit): array
    {
        $paymentCode = $deposit->payment_code;

        // QRIS string (EMV 000201...) → render QR SVG di server jadi data URI
        $qrDataUri = null;

        // Sumber QRIS: bisa langsung di payment_code, atau tersimpan di instructions (mis. OdzrePay)
        $qrString = null;
        if ($paymentCode && str_starts_with($paymentCode, '000201')) {
            $qrString = $paymentCode;
        } elseif (is_array($deposit->payment_instructions)) {
            foreach ($deposit->payment_instructions as $guide) {
                $candidate = $guide['qris_string'] ?? ($guide['qr_string'] ?? null);
                if ($candidate && str_starts_with($candidate, '000201')) {
                    $qrString = $candidate;
                    break;
                }
            }
        }

        if ($qrString) {
            try {
                $renderer = new \BaconQrCode\Renderer\ImageRenderer(
                    new \BaconQrCode\Renderer\RendererStyle\RendererStyle(300),
                    new \BaconQrCode\Renderer\Image\SvgImageBackEnd()
                );
                $svg = (new \BaconQrCode\Writer($renderer))->writeString($qrString);
                $qrDataUri = 'data:image/svg+xml;base64,' . base64_encode($svg);
            } catch (\Throwable $e) {
                Log::warning("Gagal render QRIS deposit {$deposit->invoice_number}: " . $e->getMessage());
            }
        }

        return [
            'invoice'       => $deposit->invoice_number,
            'amount'        => (float) $deposit->amount,
            'fee'           => (float) $deposit->fee,
            'total'         => (float) $deposit->total_amount,
            'method'        => $deposit->payment_name ?? $deposit->payment_method,
            'payment_code'  => $paymentCode,
            'qr_data_uri'   => $qrDataUri,
            'status'        => $deposit->payment_status,
            'expired_at'    => $deposit->expired_at?->toISOString(),
            'instructions'  => $deposit->payment_instructions ?? [],
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Deposit::query()->where('user_id', auth()->id())->latest()
            )
            ->columns([
                Tables\Columns\TextColumn::make('invoice_number')
                    ->label('Invoice')
                    ->searchable()
                    ->copyable(),
                Tables\Columns\TextColumn::make('amount')
                    ->label('Nominal')
                    ->formatStateUsing(fn($state) => 'Rp ' . number_format($state, 0, ',', '.'))
                    ->sortable(),
                Tables\Columns\TextColumn::make('fee')
                    ->label('Fee')
                    ->formatStateUsing(fn($state) => 'Rp ' . number_format($state, 0, ',', '.')),
                Tables\Columns\TextColumn::make('total_amount')
                    ->label('Total')
                    ->formatStateUsing(fn($state) => 'Rp ' . number_format($state, 0, ',', '.'))
                    ->sortable(),
                Tables\Columns\TextColumn::make('payment_name')
                    ->label('Metode'),
                Tables\Columns\TextColumn::make('payment_status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'UNPAID' => 'warning',
                        'PAID' => 'success',
                        'EXPIRED', 'FAILED' => 'danger',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Tanggal')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->paginated([10, 25, 50]);
    }
}