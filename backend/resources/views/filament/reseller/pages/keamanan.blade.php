<x-filament-panels::page>
    <div class="space-y-6">

        {{-- API Key --}}
        <x-filament::section icon="heroicon-o-key" heading="API Key">
            <p class="text-sm text-gray-500 dark:text-gray-400 mb-2">Gunakan API Key ini untuk autentikasi request ke REST API.</p>
            <div class="flex items-center gap-3">
                <code class="flex-1 px-4 py-3 rounded-lg bg-gray-100 dark:bg-gray-800 font-mono text-sm break-all select-all">{{ $this->getApiKey() }}</code>
                <x-filament::button
                    size="sm"
                    icon="heroicon-o-clipboard"
                    x-on:click="navigator.clipboard.writeText('{{ $this->getApiKey() }}').then(() => $tooltip('Copied!'))"
                >
                    Copy
                </x-filament::button>
            </div>
            <div class="mt-4">
                <x-filament::button
                    color="danger"
                    size="sm"
                    icon="heroicon-o-arrow-path"
                    wire:click="regenerateApiKey"
                    wire:confirm="Yakin ingin regenerate API Key? API Key lama akan tidak berlaku."
                >
                    Regenerate API Key
                </x-filament::button>
            </div>
        </x-filament::section>

        {{-- X-API-KEY --}}
        <x-filament::section icon="heroicon-o-lock-closed" heading="X-API-KEY (Website)">
            <p class="text-sm text-gray-500 dark:text-gray-400 mb-2">Header X-API-KEY yang diperlukan untuk setiap request API.</p>
            <div class="flex items-center gap-3">
                <code class="flex-1 px-4 py-3 rounded-lg bg-gray-100 dark:bg-gray-800 font-mono text-sm break-all select-all">{{ $this->getXApiKey() }}</code>
                <x-filament::button
                    size="sm"
                    icon="heroicon-o-clipboard"
                    x-on:click="navigator.clipboard.writeText('{{ $this->getXApiKey() }}').then(() => $tooltip('Copied!'))"
                >
                    Copy
                </x-filament::button>
            </div>
        </x-filament::section>

        {{-- API Documentation --}}
        <x-filament::section icon="heroicon-o-document-text" heading="Informasi API">
            <div class="space-y-3 text-sm">
                <div>
                    <span class="font-medium text-gray-700 dark:text-gray-300">Base URL:</span>
                    <code class="ml-2 px-2 py-1 rounded bg-gray-100 dark:bg-gray-800 font-mono">{{ $this->getApiBaseUrl() }}</code>
                </div>
                <div>
                    <span class="font-medium text-gray-700 dark:text-gray-300">Headers yang diperlukan:</span>
                    <div class="mt-1 p-3 rounded-lg bg-gray-100 dark:bg-gray-800 font-mono text-xs">
                        X-API-KEY: {{ $this->getXApiKey() }}<br>
                        Content-Type: application/json
                    </div>
                </div>
                <div>
                    <span class="font-medium text-gray-700 dark:text-gray-300">Body parameter:</span>
                    <div class="mt-1 p-3 rounded-lg bg-gray-100 dark:bg-gray-800 font-mono text-xs">
                        "api_key": "{{ $this->getApiKey() }}"
                    </div>
                </div>
            </div>
        </x-filament::section>

    </div>
</x-filament-panels::page>
