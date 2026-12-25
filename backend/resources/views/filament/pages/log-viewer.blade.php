<x-filament::page>
    <div class="p-4 rounded-lg shadow space-y-4">
        <h2 class="text-lg font-semibold mb-4">Laravel Log Viewer</h2>
        
        <div class="flex justify-between items-center">
            <x-filament::button wire:click="clearLog" color="danger">
                Clear Log
            </x-filament::button>
        </div>

        <div class="border p-4 overflow-auto max-h-[600px] text-sm">
            @foreach($this->getLogs() as $log)
                <p class="whitespace-pre-wrap {{ str_contains($log, 'ERROR') ? 'text-red-500' : 'text-gray-800' }}">
                    {{ $log }}
                </p>
            @endforeach
        </div>
    </div>
</x-filament::page>
