<x-filament::section class="h-full">
    <div wire:poll.60s class="flex flex-col md:flex-row md:items-center justify-between gap-2">
        <span class="text-xl font-bold text-gray-950 dark:text-white mt-1">
            {{ now()->translatedFormat('l, d F Y - H:i') }}
        </span>
        @php
            $tenant = \Filament\Facades\Filament::getTenant();
        @endphp
        @if($tenant)
            <div class="flex flex-wrap items-center gap-2 mt-1 text-sm text-gray-600 dark:text-gray-400">
                <span class="text-gray-400 dark:text-gray-600 hidden md:inline">|</span>
                <span class="font-medium">Perusahaan: <span class="text-indigo-600 dark:text-indigo-400 font-semibold">{{ $tenant->name }}</span></span>
                <span class="text-gray-400 dark:text-gray-600">|</span>
                <span class="font-medium">Kasir: <span class="text-emerald-600 dark:text-emerald-400 font-semibold">{{ $tenant->kasir?->name ?? 'Belum Ditentukan' }}</span></span>
            </div>
        @endif
    </div>
</x-filament::section>
