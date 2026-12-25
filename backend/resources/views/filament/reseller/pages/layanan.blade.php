<x-filament-panels::page>
    {{-- Form Order --}}
    <form wire:submit="buy">
        {{ $this->form }}
        <div class="mt-4">
            <x-filament::button type="submit" color="success" icon="heroicon-o-shopping-cart">
                Beli Sekarang
            </x-filament::button>
        </div>
    </form>

    {{-- Invoice transaksi yang baru berhasil --}}
    @php
        $invoice = $this->invoice;
    @endphp

    @if($invoice)
        <div class="mt-6 rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
            <dl class="space-y-2 text-sm">
                <div class="flex gap-2">
                    <dt class="w-20 shrink-0 text-gray-500 dark:text-gray-400">Reff ID</dt>
                    <dd class="font-mono text-gray-900 dark:text-white">{{ $invoice->ref_id ?: $invoice->order_id }}</dd>
                </div>
                <div class="flex gap-2">
                    <dt class="w-20 shrink-0 text-gray-500 dark:text-gray-400">Game</dt>
                    <dd class="text-gray-900 dark:text-white">{{ $invoice->games }}</dd>
                </div>
                <div class="flex gap-2">
                    <dt class="w-20 shrink-0 text-gray-500 dark:text-gray-400">Produk</dt>
                    <dd class="text-gray-900 dark:text-white">{{ $invoice->product }}</dd>
                </div>
                <div class="flex gap-2">
                    <dt class="w-20 shrink-0 text-gray-500 dark:text-gray-400">Metode</dt>
                    <dd class="text-gray-900 dark:text-white">{{ $invoice->payment_name ?: $invoice->payment_method }}</dd>
                </div>
            </dl>

            <div class="mt-4 border-t border-gray-200 pt-3 dark:border-gray-700" data-sn="{{ $invoice->serial_number }}">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="text-sm text-gray-500 dark:text-gray-400">SN</span>

                    @if(filled($invoice->serial_number))
                        <x-filament::button
                            size="xs"
                            color="gray"
                            icon="heroicon-o-clipboard-document"
                            x-on:click="navigator.clipboard.writeText($el.closest('[data-sn]').dataset.sn); new FilamentNotification().title('SN berhasil disalin').success().send()"
                        >
                            Salin
                        </x-filament::button>
                    @endif
                </div>

                @if(filled($invoice->serial_number))
                    <pre class="mt-2 whitespace-pre-wrap break-words rounded-lg bg-gray-50 p-3 text-sm text-gray-800 dark:bg-gray-800 dark:text-gray-100">{{ $invoice->serial_number }}</pre>
                @else
                    <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">-</p>
                @endif
            </div>
        </div>
    @endif

    {{-- Daftar Layanan --}}
    @if($this->game_id)
        <x-filament::section class="mt-6" icon="heroicon-o-list-bullet" heading="Daftar Layanan {{ $this->selectedGameTitle }}">
            {{-- Search Bar --}}
            <div class="mb-4">
                <input
                    type="text"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Cari layanan berdasarkan kode, nama, atau kategori..."
                    class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm"
                />
            </div>

            @php
                $filtered = $this->filteredProducts;
                $grouped = collect($filtered)->groupBy('category');
            @endphp

            @if(count($filtered) > 0)
                @foreach($grouped as $category => $products)
                    <div class="mb-4">
                        <h3 class="text-sm font-semibold text-primary-600 dark:text-primary-400 mb-2 flex items-center gap-2">
                            <x-heroicon-o-tag class="w-4 h-4" />
                            {{ $category }}
                        </h3>
                        <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700">
                            <table class="w-full text-sm">
                                <thead class="bg-gray-50 dark:bg-gray-800">
                                    <tr>
                                        <th class="px-4 py-2 text-left font-medium text-gray-600 dark:text-gray-300">Kode</th>
                                        <th class="px-4 py-2 text-left font-medium text-gray-600 dark:text-gray-300">Nama Produk</th>
                                        <th class="px-4 py-2 text-right font-medium text-gray-600 dark:text-gray-300">Harga</th>
                                        <th class="px-4 py-2 text-center font-medium text-gray-600 dark:text-gray-300">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                    @foreach($products as $product)
                                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors">
                                            <td class="px-4 py-2 font-mono text-xs text-gray-500 dark:text-gray-400">{{ $product['code'] }}</td>
                                            <td class="px-4 py-2 text-gray-900 dark:text-gray-100">
                                                {{ $product['title'] }}
                                                @if($product['is_promo'])
                                                    <span class="ml-1 inline-flex items-center px-1.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-700 dark:bg-red-900 dark:text-red-300">
                                                        PROMO
                                                    </span>
                                                @endif
                                            </td>
                                            <td class="px-4 py-2 text-right font-semibold">
                                                @if($product['is_promo'] && $product['original_price'])
                                                    <span class="line-through text-gray-400 text-xs mr-1">Rp {{ number_format($product['original_price'], 0, ',', '.') }}</span>
                                                    <span class="text-red-600 dark:text-red-400">Rp {{ number_format($product['price'], 0, ',', '.') }}</span>
                                                @else
                                                    <span class="text-gray-900 dark:text-gray-100">Rp {{ number_format($product['price'], 0, ',', '.') }}</span>
                                                @endif
                                            </td>
                                            <td class="px-4 py-2 text-center">
                                                @if($product['is_out_of_stock'])
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-700 dark:bg-red-900 dark:text-red-300">
                                                        Stok Habis
                                                    </span>
                                                @elseif($product['status'] == 1)
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-700 dark:bg-green-900 dark:text-green-300">
                                                        Tersedia
                                                        @if($product['stock_available'] !== null)
                                                            ({{ $product['stock_available'] }})
                                                        @endif
                                                    </span>
                                                @else
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-500 dark:bg-gray-800 dark:text-gray-400">
                                                        Nonaktif
                                                    </span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endforeach

                <p class="text-xs text-gray-400 mt-2">Total: {{ count($filtered) }} layanan</p>
            @else
                <div class="text-center py-8 text-gray-400">
                    <x-heroicon-o-magnifying-glass class="w-8 h-8 mx-auto mb-2" />
                    <p>Tidak ada layanan ditemukan.</p>
                </div>
            @endif
        </x-filament::section>
    @endif
</x-filament-panels::page>
