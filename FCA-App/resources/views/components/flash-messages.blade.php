@if (session('success'))
    <div role="alert" class="flex items-start justify-between gap-3 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
        <span>{{ session('success') }}</span>
        <button type="button" data-dismiss-alert aria-label="Tutup pemberitahuan" class="text-emerald-600 hover:text-emerald-900 shrink-0 text-xs font-medium">
            &times;
        </button>
    </div>
@endif

@if (session('status'))
    <div role="alert" class="flex items-start justify-between gap-3 rounded-lg border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-800">
        <span>{{ session('status') }}</span>
        <button type="button" data-dismiss-alert aria-label="Tutup pemberitahuan" class="text-blue-600 hover:text-blue-900 shrink-0 text-xs font-medium">
            &times;
        </button>
    </div>
@endif

@if (session('error'))
    <div role="alert" class="flex items-start justify-between gap-3 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
        <span>{{ session('error') }}</span>
        <button type="button" data-dismiss-alert aria-label="Tutup pemberitahuan" class="text-rose-600 hover:text-rose-900 shrink-0 text-xs font-medium">
            &times;
        </button>
    </div>
@endif

@if ($errors->any())
    <div role="alert" class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
        <p class="font-medium mb-1">Mohon periksa kembali isian berikut:</p>
        <ul class="list-disc list-inside space-y-0.5 text-rose-700">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
