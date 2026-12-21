@props([
    'title' => 'FCA Net',
])

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }} — FCA Net</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-surface text-ink flex flex-col justify-between">
    <main class="flex-1 flex items-center justify-center px-4 py-10 sm:px-6">
        <div class="w-full max-w-md space-y-6">
            {{-- Brand Header --}}
            <div class="text-center space-y-1.5">
                <a href="{{ route('login') }}" class="inline-flex items-center gap-2.5 text-ink hover:opacity-85 transition">
                    <span class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-brand text-white shadow-xs">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.288 15.038a5.25 5.25 0 0 1 7.424 0M5.106 11.856c3.807-3.808 9.98-3.808 13.788 0M1.924 8.674c5.565-5.565 14.587-5.565 20.152 0M12.53 18.22l-.53.53-.53-.53a.75.75 0 0 1 1.06 0Z" />
                        </svg>
                    </span>
                    <span class="text-left">
                        <span class="block text-base font-semibold tracking-tight text-slate-900">FCA Net</span>
                        <span class="block text-xs text-slate-500">Karangpakis • Portal Layanan WiFi</span>
                    </span>
                </a>
            </div>

            {{-- Card --}}
            <div class="bg-white border border-slate-200 rounded-xl shadow-xs p-6 sm:p-8">
                {{ $slot }}
            </div>
        </div>
    </main>

    <footer class="py-5 px-4 text-center text-xs text-slate-400">
        &copy; {{ date('Y') }} FCA Net Karangpakis. Sistem Pengelolaan Pelanggan &amp; Tagihan WiFi.
    </footer>
</body>
</html>
