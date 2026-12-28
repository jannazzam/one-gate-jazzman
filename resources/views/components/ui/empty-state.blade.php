@props([
    'title' => 'Belum ada data',
    'description' => 'Data yang Anda cari atau buat akan tampil di sini.',
    'icon' => 'heroicon-o-inbox',
])

<div {{ $attributes->merge(['class' => 'text-center py-12 px-4']) }}>
    <div class="w-12 h-12 rounded-full bg-slate-100 text-slate-400 inline-flex items-center justify-center mb-3">
        <x-dynamic-component :component="$icon" class="w-6 h-6" />
    </div>

    <h3 class="text-sm font-semibold text-slate-900">{{ $title }}</h3>
    <p class="mt-1 text-sm text-slate-500 max-w-sm mx-auto">{{ $description }}</p>

    @isset($action)
        <div class="mt-4">
            {{ $action }}
        </div>
    @endisset
</div>
