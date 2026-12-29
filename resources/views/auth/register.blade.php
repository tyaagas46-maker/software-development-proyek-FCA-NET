<x-layouts.guest title="Daftar Akun Pelanggan">
    <div class="space-y-6">
        <div class="space-y-1">
            <h1 class="text-xl font-semibold tracking-tight text-slate-900">Daftar Akun Pelanggan</h1>
            <p class="text-sm text-slate-500">Masukkan nomor HP yang terdaftar dan kode aktivasi dari pengelola FCA Net.</p>
        </div>

        <x-flash-messages />

        <form action="{{ route('register.process') }}" method="POST" class="space-y-4">
            @csrf

            <x-form.input
                name="no_hp"
                label="Nomor HP (WhatsApp)"
                type="text"
                inputmode="tel"
                :value="old('no_hp')"
                placeholder="08xxxxxxxxxx"
                autocomplete="tel"
                hint="Nomor HP ini akan digunakan untuk masuk ke akun Anda."
                required
                autofocus
            />

            <x-form.input
                name="kode_aktivasi"
                label="Kode Aktivasi"
                type="text"
                :value="old('kode_aktivasi')"
                placeholder="Contoh: A7K9M2"
                maxlength="20"
                class="uppercase tracking-widest font-mono"
                hint="Minta kode aktivasi 6 karakter kepada admin FCA Net untuk memverifikasi nomor Anda."
                required
            />

            <x-form.input
                name="password"
                label="Kata Sandi"
                type="password"
                placeholder="Minimal 6 karakter"
                autocomplete="new-password"
                minlength="6"
                required
            />

            <x-form.input
                name="password_confirmation"
                label="Konfirmasi Kata Sandi"
                type="password"
                placeholder="Ulangi kata sandi"
                autocomplete="new-password"
                minlength="6"
                required
            />

            <x-button type="submit" class="w-full">
                Daftar Akun
            </x-button>
        </form>

        <div class="pt-4 border-t border-slate-100 text-center text-sm text-slate-500">
            Sudah punya akun?
            <a href="{{ route('login') }}" class="font-medium text-brand hover:text-brand-hover hover:underline underline-offset-4">
                Masuk di sini
            </a>
        </div>
    </div>
</x-layouts.guest>
