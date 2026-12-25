<x-filament-panels::page>
    @php
        $methods = $this->methods;
        $totalToPay = $this->totalToPay;
        $selected = $this->selectedMethod;
    @endphp

    {{-- ================= STEP 3: INVOICE ================= --}}
    @if($this->step === 'invoice' && $this->depositResult)
        <div wire:poll.5s="refreshStatus" class="space-y-4">
            <x-filament::section
                icon="heroicon-o-document-check"
                heading="Invoice Deposit"
                description="Selesaikan pembayaran sesuai detail di bawah ini."
            >
                <x-slot name="afterHeader">
                    <span class="fi-badge fi-badge-size-md {{ $this->depositResult['status'] === 'PAID' ? 'fi-color-success' : 'fi-color-warning' }}"
                          style="display:inline-flex;align-items:center;gap:.25rem;padding:.25rem .625rem;border-radius:.375rem;font-size:.75rem;font-weight:600;color:#fff;">
                        {{ $this->depositResult['status'] }}
                    </span>
                </x-slot>

                <div class="space-y-4 text-sm">
                    {{-- Ringkasan --}}
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Invoice</p>
                            <div class="flex items-center gap-2 font-semibold">
                                <span>{{ $this->depositResult['invoice'] }}</span>
                                <button type="button"
                                        x-data
                                        @click="$wire.js(`navigator.clipboard.writeText('${$this->depositResult['invoice']}')`)"
                                        class="text-primary-500 hover:text-primary-400">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 17.25v3.375c0 .621-.504 1.125-1.125 1.125h-9.75a1.125 1.125 0 0 1-1.125-1.125V7.875c0-.621.504-1.125 1.125-1.125H6.75a9.06 9.06 0 0 1 1.5.124m7.5 7.375a9 9 0 0 0 9-9m-9 9a9 9 0 0 1-9-9m9 9h3.75M21 9h-3.75M21 9V6.75A2.25 2.25 0 0 0 18.75 4.5H18M6 6.75A2.25 2.25 0 0 1 8.25 4.5H9" />
                                    </svg>
                                </button>
                            </div>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Metode Pembayaran</p>
                            <p class="font-semibold">{{ $this->depositResult['method'] }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Nominal Deposit</p>
                            <p class="font-semibold">Rp {{ number_format($this->depositResult['amount'], 0, ',', '.') }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Fee</p>
                            <p class="font-semibold">Rp {{ number_format($this->depositResult['fee'], 0, ',', '.') }}</p>
                        </div>
                    </div>

                    {{-- Total + countdown --}}
                    <div class="flex flex-wrap items-center justify-between gap-3 border-y border-gray-200 dark:border-gray-700 py-3">
                        <div>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Total Pembayaran</p>
                            <p class="text-xl font-bold text-primary-500">
                                Rp {{ number_format($this->depositResult['total'], 0, ',', '.') }}
                            </p>
                        </div>
                        @if($this->depositResult['status'] === 'UNPAID' && $this->depositResult['expired_at'])
                            <div class="text-right">
                                <p class="text-xs text-gray-500 dark:text-gray-400">Bayar sebelum</p>
                                <p class="font-semibold text-danger-500"
                                   x-data="countdown('{{ \Carbon\Carbon::parse($this->depositResult['expired_at'])->toIso8601String() }}', '{{ \Carbon\Carbon::parse($this->depositResult['expired_at'])->getTimestamp() }}', {{ now()->getTimestamp() }})"
                                   x-text="timeLeft"></p>
                            </div>
                        @endif
                    </div>

                    @if($this->depositResult['status'] === 'PAID')
                        <div class="rounded-lg bg-success-50 dark:bg-success-500/10 border border-success-200 dark:border-success-500/20 p-4 text-success-600 dark:text-success-400 text-sm font-medium">
                            ✅ Pembayaran diterima — saldo kamu sudah ditambahkan.
                        </div>
                    @elseif($this->depositResult['status'] === 'EXPIRED' || $this->depositResult['status'] === 'FAILED')
                        <div class="rounded-lg bg-danger-50 dark:bg-danger-500/10 border border-danger-200 dark:border-danger-500/20 p-4 text-danger-600 dark:text-danger-400 text-sm font-medium">
                            Deposit {{ strtolower($this->depositResult['status']) }}. Silakan buat deposit baru.
                        </div>
                    @else
                        {{-- QR / payment detail --}}
                        @php
                            $pc = $this->depositResult['payment_code'];
                            $qrUri = $this->depositResult['qr_data_uri'] ?? null;
                            $isQrString = (bool) $qrUri;
                            $isImage = $pc && ! $qrUri && preg_match('/\.(png|jpg|jpeg|webp)$/i', $pc);
                            $isAddress = $pc && ! $qrUri && ! $isImage && str_contains($pc, '0x');
                        @endphp

                        @if($qrUri)
                            <div class="flex flex-col items-center gap-2">
                                <img src="{{ $qrUri }}" alt="QRIS" class="w-44 h-44 rounded-lg border border-gray-200 dark:border-gray-700 bg-white p-2">
                                <p class="text-xs text-gray-500 dark:text-gray-400">Scan QRIS di atas menggunakan aplikasi e-wallet / m-banking</p>
                            </div>
                        @elseif($isImage)
                            <div class="flex flex-col items-center gap-2">
                                <img src="{{ $pc }}" alt="QRIS" class="w-44 h-44 rounded-lg border border-gray-200 dark:border-gray-700 bg-white p-2 object-contain">
                                <p class="text-xs text-gray-500 dark:text-gray-400">Scan QR di atas</p>
                            </div>
                        @elseif($isAddress)
                            <div class="space-y-2">
                                <p class="text-xs text-gray-500 dark:text-gray-400">Alamat USDT (BEP20) — kirim sesuai jumlah yang tertera</p>
                                <div class="flex items-center gap-2 rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 p-3">
                                    <code class="text-xs break-all flex-1">{{ $pc }}</code>
                                    <button type="button" x-data @click="$wire.js(`navigator.clipboard.writeText('${$pc}')`)"
                                            class="text-xs font-semibold text-primary-500 hover:text-primary-400 whitespace-nowrap">Copy</button>
                                </div>
                            </div>
                        @elseif($pc)
                            <div class="space-y-2">
                                <p class="text-xs text-gray-500 dark:text-gray-400">Nomor / Kode Pembayaran</p>
                                <div class="flex items-center gap-2 rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 p-3">
                                    <code class="text-xs break-all flex-1">{{ $pc }}</code>
                                    <button type="button" x-data @click="$wire.js(`navigator.clipboard.writeText('${$pc}')`)"
                                            class="text-xs font-semibold text-primary-500 hover:text-primary-400 whitespace-nowrap">Copy</button>
                                </div>
                            </div>
                        @endif

                        {{-- Instruksi pembayaran --}}
                        @if(!empty($this->depositResult['instructions']))
                            @foreach(($this->depositResult['instructions']) as $guide)
                                <div class="rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/60 p-4">
                                    @if(!empty($guide['title']))
                                        <p class="text-sm font-semibold mb-2">{{ $guide['title'] }}</p>
                                    @endif
                                    @if(!empty($guide['steps']) && (is_array($guide['steps']) || is_string($guide['steps'])))
                                        <ol class="list-decimal list-inside space-y-1 text-xs text-gray-600 dark:text-gray-300">
                                            @php $steps = is_array($guide['steps']) ? $guide['steps'] : [$guide['steps']]; @endphp
                                            @foreach($steps as $stepText)
                                                <li>{{ $stepText }}</li>
                                            @endforeach
                                        </ol>
                                    @endif
                                </div>
                            @endforeach
                        @endif

                        <p class="text-xs text-gray-400 italic">
                            Status pembayaran diperiksa otomatis setiap 5 detik. Pastikan kamu membayar tepat sesuai jumlah yang tertera.
                        </p>
                    @endif
                </div>
            </x-filament::section>

            <div class="flex justify-start">
                <button type="button" wire:click="newDeposit"
                        class="text-sm font-medium text-primary-500 hover:text-primary-400">
                    ← Buat deposit baru
                </button>
            </div>
        </div>

        {{-- ================= STEP 2: KONFIRMASI ================= --}}
    @elseif($this->step === 'confirm' && $selected)
        <x-filament::section
            icon="heroicon-o-clipboard-document-check"
            heading="Konfirmasi Deposit"
            description="Pastikan data deposit kamu sudah benar sebelum melanjutkan pembayaran."
        >
            <div class="space-y-3 text-sm">
                <div class="flex justify-between">
                    <span class="text-gray-500 dark:text-gray-400">Nominal Deposit</span>
                    <span class="font-semibold">Rp {{ number_format($this->amount, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500 dark:text-gray-400">Metode Pembayaran</span>
                    <span class="font-semibold">{{ $selected['name'] }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500 dark:text-gray-400">Fee</span>
                    <span class="font-semibold">
                        {{ $selected['fee'] > 0 ? 'Rp ' . number_format($selected['fee'], 0, ',', '.') : '' }}
                        {{ $selected['fee_percent'] > 0 ? ' + ' . $selected['fee_percent'] . '%' : '' }}
                        {{ $selected['fee'] <= 0 && $selected['fee_percent'] <= 0 ? 'Gratis' : '' }}
                    </span>
                </div>
                <div class="flex justify-between border-t border-gray-200 dark:border-gray-700 pt-3">
                    <span class="font-semibold">Total Pembayaran</span>
                    <span class="font-bold text-primary-500">Rp {{ number_format($totalToPay, 0, ',', '.') }}</span>
                </div>
            </div>

            <div class="mt-4 flex gap-2">
                <button type="button" wire:click="$set('step', 'form')"
                        class="inline-flex items-center justify-center rounded-lg border border-gray-300 dark:border-gray-600 px-4 py-2 text-sm font-medium hover:bg-gray-50 dark:hover:bg-gray-800">
                    ← Kembali
                </button>
                <button type="button" wire:click="submit"
                        wire:loading.attr="disabled"
                        class="inline-flex items-center justify-center gap-2 rounded-lg bg-primary-500 px-4 py-2 text-sm font-semibold text-white hover:bg-primary-400 disabled:opacity-50">
                    Konfirmasi & Bayar
                </button>
            </div>
        </x-filament::section>

    {{-- ================= STEP 1: FORM ================= --}}
    @else
        <div class="space-y-4">
            {{-- Nominal --}}
            <x-filament::section icon="heroicon-o-currency-dollar" heading="Nominal Deposit">
                <div class="space-y-4">
                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                        @foreach([20000, 50000, 100000, 150000, 200000, 300000, 500000, 1000000] as $nominal)
                            <button type="button"
                                    wire:click="$set('amount', {{ $nominal }})"
                                    class="rounded-lg border px-3 py-2.5 text-sm font-medium transition
                                        {{ $this->amount == $nominal
                                            ? 'border-primary-500 bg-primary-500/10 text-primary-500 ring-1 ring-primary-500'
                                            : 'border-gray-200 dark:border-gray-700 hover:border-primary-400 hover:ring-1 hover:ring-primary-400' }}">
                            Rp {{ number_format($nominal, 0, ',', '.') }}
                            </button>
                        @endforeach
                    </div>

                    <div>
                        <label class="text-xs font-medium text-gray-500 dark:text-gray-400">Atau masukkan nominal sendiri</label>
                        <div class="mt-1.5 relative">
                            <span class="absolute inset-y-0 left-3 flex items-center text-sm text-gray-400">Rp</span>
                            <input type="number" wire:model.live="amount" min="1000"
                                   placeholder="Masukkan nominal"
                                   class="fi-input w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-transparent py-2 pl-9 pr-3 text-sm focus:border-primary-500 focus:ring-1 focus:ring-primary-500">
                        </div>
                        <p class="mt-1 text-xs text-gray-400">Minimal Rp 1.000</p>
                    </div>
                </div>
            </x-filament::section>

            {{-- Metode Pembayaran --}}
            <x-filament::section icon="heroicon-o-credit-card" heading="Pilih Pembayaran">
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    @forelse($methods as $method)
                        @php
                            $base = (float) ($this->amount ?? 0);
                            $mTotal = $base + $method['fee'] + floor(($method['fee_percent'] * $base) / 100);
                            $active = $this->method_code === $method['code'];
                        @endphp
                        <button type="button"
                                wire:click="$set('method_code', '{{ $method['code'] }}')"
                                class="flex flex-col items-start rounded-lg border bg-gray-50 dark:bg-gray-800/60 p-3 text-left transition
                                    {{ $active
                                        ? 'border-primary-500 ring-2 ring-primary-500 ring-offset-1 dark:ring-offset-gray-900'
                                        : 'border-transparent ring-1 ring-gray-200 dark:ring-gray-700 hover:ring-primary-400' }}">
                            @if($method['images'])
                                <img src="{{ $method['images'] }}" alt="{{ $method['name'] }}" class="mb-2 h-5 max-w-[120px] object-contain">
                            @endif
                            <div class="flex w-full justify-between text-xs font-semibold">
                                <span>{{ $method['name'] }}</span>
                                @if($base > 0)
                                    <span class="text-primary-500">Rp {{ number_format($mTotal, 0, ',', '.') }}</span>
                                @endif
                            </div>
                            <div class="mt-1.5 h-px w-full bg-gray-200 dark:bg-gray-700"></div>
                            <span class="mt-1.5 text-[11px] italic text-gray-500 dark:text-gray-400">
                                {{ $method['fee'] > 0 || $method['fee_percent'] > 0
                                    ? 'Fee +Rp' . number_format($method['fee'], 0, ',', '.') . ($method['fee_percent'] > 0 ? ' + ' . $method['fee_percent'] . '%' : '')
                                    : 'Tanpa fee' }}
                            </span>
                        </button>
                    @empty
                        <p class="text-sm text-gray-500">Belum ada metode pembayaran tersedia.</p>
                    @endforelse
                </div>
            </x-filament::section>

            {{-- Button --}}
            <div class="flex justify-end border-t border-gray-200 dark:border-gray-700 pt-4">
                <button type="button" wire:click="continueToConfirm"
                        class="inline-flex items-center justify-center gap-2 rounded-lg bg-primary-500 px-5 py-2.5 text-sm font-semibold text-white hover:bg-primary-400 disabled:opacity-50"
                        wire:loading.attr="disabled">
                    Lanjutkan Pembayaran
                </button>
            </div>
        </div>
    @endif

    {{-- Riwayat deposit --}}
    <div class="mt-6">
        {{ $this->table }}
    </div>

    {{-- Countdown script --}}
    @assets
        <script>
            function countdown(expIso, expTs, nowTs) {
                return {
                    timeLeft: '',
                    init() {
                        const exp = expTs * 1000;
                        const tick = () => {
                            const diff = Math.floor((exp - Date.now()) / 1000);
                            if (diff <= 0) { this.timeLeft = 'Expired'; return; }
                            const d = Math.floor(diff / 86400);
                            const h = Math.floor((diff % 86400) / 3600);
                            const m = Math.floor((diff % 3600) / 60);
                            const s = diff % 60;
                            this.timeLeft = `${d > 0 ? d + ' hari ' : ''}${h > 0 ? h + ' jam ' : ''}${m} menit ${s} detik`;
                        };
                        tick();
                        setInterval(tick, 1000);
                    }
                };
            }
        </script>
    @endassets
</x-filament-panels::page>