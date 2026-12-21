<x-layouts.guest title="Masuk">
    <div class="space-y-6">
        <div class="space-y-1">
            <h1 class="text-xl font-semibold tracking-tight text-slate-900">Masuk ke Akun</h1>
            <p class="text-sm text-slate-500">Masukkan username admin atau nomor HP Anda yang terdaftar.</p>
        </div>

        <x-flash-messages />

        <form action="{{ route('login.process') }}" method="POST" class="space-y-4">
            @csrf

            <x-form.input
                name="username"
                label="Username / No. HP"
                type="text"
                :value="old('username')"
                placeholder="Contoh: 081234567890"
                autocomplete="username"
                required
                autofocus
            />

            <x-form.input
                name="password"
                label="Kata Sandi"
                type="password"
                placeholder="Masukkan kata sandi"
                autocomplete="current-password"
                required
            />

            <div class="flex items-center justify-between pt-1">
                <label for="remember" class="inline-flex items-center gap-2 text-sm text-slate-600 cursor-pointer select-none">
                    <input
                        id="remember"
                        type="checkbox"
                        name="remember"
                        @checked(old('remember'))
                        class="h-4 w-4 rounded border-slate-300 text-brand focus:ring-brand/30"
                    >
                    <span>Ingat saya</span>
                </label>
            </div>

            <x-button type="submit" class="w-full">
                Masuk
            </x-button>
        </form>

        <div class="pt-4 border-t border-slate-100 text-center text-sm text-slate-500">
            Sudah berlangganan FCA Net?
            <a href="{{ route('register') }}" class="font-medium text-brand hover:text-brand-hover hover:underline underline-offset-4">
                Daftar akun di sini
            </a>
        </div>
    </div>
</x-layouts.guest>
