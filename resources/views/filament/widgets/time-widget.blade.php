<x-filament-widgets::widget>
    <x-filament::section>
        <div wire:poll.60s class="flex flex-col justify-center h-full">
            <span class="text-xl font-bold text-gray-950 dark:text-white mt-1">{{ now()->translatedFormat('l, d F Y - H:i') }}</span>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
