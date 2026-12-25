<x-filament-panels::page>
    <form wire:submit="submit">
        {{ $this->form }}
        <div class="mt-4">
            <x-filament::button type="submit" color="warning" icon="heroicon-o-arrow-path">
                Reset Key
            </x-filament::button>
        </div>
    </form>

    {{-- Info Box --}}
    <x-filament::section class="mt-6" icon="heroicon-o-information-circle" heading="Informasi">
        <div class="text-sm text-gray-500 dark:text-gray-400 space-y-3">
            <div>
                <p class="font-semibold text-gray-700 dark:text-gray-300">🎮 HG Cheats</p>
                <p>Mereset HWID key pada akun HG Cheats. Masukkan username yang benar.</p>
            </div>
            <hr class="border-gray-200 dark:border-gray-700" />
            <div>
                <p class="font-semibold text-gray-700 dark:text-gray-300">💧 Drip</p>
                <p>Mereset license key Drip. Masukkan license key yang ingin direset.</p>
                <p class="text-xs mt-1 text-gray-400">Reset memiliki limit harian. Status akan ditampilkan setelah proses reset.</p>
            </div>
            <hr class="border-gray-200 dark:border-gray-700" />
            <div>
                <p class="font-semibold text-gray-700 dark:text-gray-300">👻 Phantom</p>
                <p>Mereset device key Phantom. Masukkan key yang ingin direset (contoh: PHTM-XXX-XXXX-XXX).</p>
                <p class="text-xs mt-1 text-gray-400">Jumlah reset tersisa akan ditampilkan setelah proses reset.</p>
            </div>
            <hr class="border-gray-200 dark:border-gray-700" />
            <div>
                <p class="font-semibold text-gray-700 dark:text-gray-300">🛠️ RezzxTools</p>
                <p>Mereset (unbind) device dari key RezzxTools. Masukkan key yang ingin direset (contoh: REZZX-XXXX-XXXX-XXXX-XXXX).</p>
                <p class="text-xs mt-1 text-gray-400">Kuota reset device ditampilkan setelah proses reset.</p>
            </div>
            <hr class="border-gray-200 dark:border-gray-700" />
            <div>
                <p class="font-semibold text-gray-700 dark:text-gray-300">🧪 Fluorite</p>
                <p>Mereset HWID (device binding) license key Fluorite. Masukkan license key yang ingin direset.</p>
                <p class="text-xs mt-1 text-gray-400">Berlaku untuk license yang diterbitkan oleh akun reseller kita.</p>
            </div>
        </div>
    </x-filament::section>
</x-filament-panels::page>
