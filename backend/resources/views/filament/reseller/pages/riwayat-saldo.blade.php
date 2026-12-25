<x-filament-panels::page>
    <div class="mb-4">
        <x-filament::section icon="heroicon-o-wallet" heading="Saldo Saat Ini">
            <p class="text-2xl font-bold">Rp {{ number_format(auth()->user()->saldo ?? 0, 0, ',', '.') }}</p>
        </x-filament::section>
    </div>

    {{ $this->table }}
</x-filament-panels::page>
