<footer class="bg-slate-900 text-slate-300 pt-16 pb-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-12 mb-12">
            <!-- Brand -->
            <div class="col-span-1 md:col-span-2">
                <div class="flex items-center mb-6">
                    <div class="w-10 h-10 bg-gradient-to-br from-blue-600 to-indigo-700 rounded-xl flex items-center justify-center shadow-lg overflow-hidden">
                        @if($settings->app_logo)
                            <img src="{{ asset('storage/' . $settings->app_logo) }}" alt="Logo" class="w-full h-full object-cover">
                        @else
                            <span class="text-white font-bold text-xl">{{ substr($settings->app_name ?? config('app.name'), 0, 1) }}</span>
                        @endif
                    </div>
                    <span class="ml-3 text-2xl font-bold tracking-tight text-white">
                        @php
                            $appName = $settings->app_name ?? config('app.name');
                            $words = explode(' ', $appName);
                            $lastWord = array_pop($words);
                            $firstPart = implode(' ', $words);
                        @endphp
                        {{ $firstPart }} <span class="text-blue-500">{{ $lastWord }}</span>
                    </span>
                </div>
                <p class="text-slate-400 max-w-md leading-relaxed">
                    Sistem Manajemen Operasional & Penjualan Terintegrasi.
                </p>
            </div>

            <!-- Links -->
            <div>
                <h4 class="text-white font-semibold mb-6">Navigasi</h4>
                <ul class="space-y-4">
                    <li><a href="/" class="hover:text-blue-500 transition-colors">Beranda</a></li>
                    <li><a href="{{ route('login') }}" class="hover:text-blue-500 transition-colors">Masuk Sistem</a></li>
                </ul>
            </div>

            
        </div>

        <div class="border-t border-slate-800 pt-8 flex flex-col md:flex-row justify-between items-center text-sm">
            <p>&copy; {{ date('Y') }} {{ $settings->app_name ?? config('app.name') }}. Hak Cipta Dilindungi.</p>
            <div class="flex space-x-6 mt-4 md:mt-0">
                <span>Versi {{ $settings->app_version ?? '1.0' }}</span>
                <span class="flex items-center">Made with <span class="text-red-500 mx-1">❤️</span> by {{ $settings->app_creator ?? 'Developer' }}</span>
            </div>
        </div>
    </div>
</footer>
