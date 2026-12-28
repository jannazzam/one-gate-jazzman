@props([
    'logs' => [],
])

<article class="lg:col-span-1 h-full bg-surface-card border border-outline rounded-ui-lg shadow-sm flex flex-col justify-between overflow-hidden">
    <div class="flex flex-col flex-1">
        <div class="px-gutter-xl py-gutter-lg border-b border-outline flex items-center justify-between gap-gutter-sm">
            <h2 class="font-title text-title-lg text-on-surface-card">Aktivitas Audit Terbaru</h2>
            <span class="font-mono text-mono-sm px-gutter-sm py-0.5 rounded-ui-sm bg-surface-subtle text-on-surface-muted border border-outline">AuditableObserver</span>
        </div>

        @if (empty($logs))
            <div class="p-gutter-xl flex-1 flex flex-col items-center justify-center text-center">
                <div class="w-10 h-10 rounded-full bg-surface-subtle border border-outline text-on-surface-muted inline-flex items-center justify-center mb-gutter-sm">
                    <x-heroicon-o-clipboard-document-list class="w-5 h-5" />
                </div>
                <p class="font-title text-title-sm text-on-surface-card">Belum ada aktivitas audit</p>
                <p class="mt-gutter-xs font-body text-body-sm text-on-surface-muted">
                    Aktivitas <span class="font-mono">created_by</span>, <span class="font-mono">updated_by</span>, dan <span class="font-mono">deleted_by</span> akan tercatat otomatis di sini.
                </p>
            </div>
        @else
            <ul class="divide-y divide-outline flex-1">
                @foreach ($logs as $log)
                    @php
                        $dotClass = match ($log['event'] ?? 'created_by') {
                            'deleted_by' => 'bg-crimson',
                            'updated_by' => 'bg-info',
                            default => 'bg-emerald',
                        };
                        $badgeClass = match ($log['event'] ?? 'created_by') {
                            'deleted_by' => 'bg-crimson-container text-on-crimson-container',
                            'updated_by' => 'bg-info-container text-on-info-container',
                            default => 'bg-emerald-container text-on-emerald-container',
                        };
                    @endphp
                    <li class="px-gutter-xl py-gutter-md flex items-start gap-gutter-md hover:bg-surface-subtle/60 transition-colors">
                        <span class="w-2.5 h-2.5 rounded-full {{ $dotClass }} mt-1.5 shrink-0" aria-hidden="true"></span>
                        <div class="flex flex-col gap-gutter-xs min-w-0 flex-1">
                            <p class="font-body text-body-sm text-on-surface-card">
                                <span class="font-semibold">{{ $log['actor'] }}</span>
                                {{ $log['verb'] }}
                                @if (! empty($log['url']))
                                    <a href="{{ $log['url'] }}" class="font-semibold hover:text-primary hover:underline">{{ $log['target'] }}</a>
                                @else
                                    <span class="font-semibold">{{ $log['target'] }}</span>
                                @endif
                            </p>
                            <div class="flex items-center justify-between gap-gutter-sm">
                                <span class="font-mono text-mono-sm px-gutter-sm py-0.5 rounded-ui-sm {{ $badgeClass }}">{{ $log['event'] }}</span>
                                <span class="font-body text-body-sm text-on-surface-muted tabular-nums">{{ $log['timeHuman'] }}</span>
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>

    <div class="px-gutter-xl py-gutter-md bg-surface-subtle border-t border-outline flex items-center justify-between">
        <span class="font-body text-body-sm text-on-surface-muted">Pelacakan otomatis aktif</span>
        <span class="font-mono text-mono-sm text-primary">UUID + Audit</span>
    </div>
</article>
