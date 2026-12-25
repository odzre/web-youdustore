<x-filament::dropdown placement="bottom-end">
    <x-slot name="trigger" class="relative">
        {{-- Icon Lonceng --}}
        <x-heroicon-o-bell class="w-6 h-6 text-gray-600 dark:text-gray-300"/>

        {{-- Ambil user yang aktif dalam 24 jam terakhir --}}
        @php
            $activeUsers = \App\Models\UserLogin::where('last_active', '>=', now()->subDay())
                ->with('user')
                ->orderByDesc('last_active')
                ->get();
        @endphp

        {{-- Badge jumlah user aktif --}}
        @if($activeUsers->count() > 0)
            <span class="absolute -top-1 -right-1 bg-red-500 text-white text-xs w-4 h-4 rounded-full flex items-center justify-center">
                {{ $activeUsers->count() }}
            </span>
        @endif
    </x-slot>

    <x-filament::dropdown.list>
        @forelse($activeUsers as $login)
            <x-filament::dropdown.list.item>
                <div class="flex flex-col text-sm">
                    {{-- Nama User --}}
                    <span class="font-medium">{{ $login->user->name }}</span>

                    {{-- Info waktu aktif --}}
                    <span class="text-xs text-gray-500">
                        Aktif {{ $login->last_active->diffForHumans() }}
                    </span>

                    {{-- Info IP & Lokasi --}}
                    <span class="text-xs text-gray-400">
                        IP: {{ $login->ip_address ?? '-' }} ({{ $login->city ?? '-' }}, {{ $login->country ?? '-' }})
                    </span>
                    <span class="text-xs text-gray-400">
                        ISP: {{ $login->isp ?? '-' }}
                    </span>

                    {{-- Info Device --}}
                    <span class="text-xs text-gray-400">
                        Device: {{ $login->device ?? '-' }}
                    </span>
                    <span class="text-xs text-gray-400">
                        Browser: {{ $login->browser ?? '-' }} | OS: {{ $login->os ?? '-' }}
                    </span>
                </div>
            </x-filament::dropdown.list.item>
        @empty
            <x-filament::dropdown.list.item>
                <span class="text-xs text-gray-500">Tidak ada user aktif 24 jam terakhir</span>
            </x-filament::dropdown.list.item>
        @endforelse
    </x-filament::dropdown.list>
</x-filament::dropdown>
