@props([
    'series7d' => [],
    'series30d' => [],
    'title' => 'Pergerakan Data & Aktivitas',
    'subtitle' => 'Perbandingan data baru dan pembaruan catatan pada workspace.',
])

@php
    $buildChart = static function (array $items): array {
        $maxRaw = 0;
        $totalCreated = 0;
        $totalUpdated = 0;
        $peakLabel = '-';
        $peakVal = 0;

        foreach ($items as $item) {
            $c = (int) ($item['created'] ?? 0);
            $u = (int) ($item['updated'] ?? 0);
            $maxRaw = max($maxRaw, $c, $u);
            $totalCreated += $c;
            $totalUpdated += $u;
            if (($c + $u) >= $peakVal) {
                $peakVal = $c + $u;
                $peakLabel = (string) ($item['fullLabel'] ?? $item['label'] ?? '-');
            }
        }

        $scaleMax = max(4, (int) (ceil(max($maxRaw, 1) / 4) * 4));
        $plotHeight = 180;
        $baseY = 200;
        $count = max(1, count($items));
        $plotWidth = 560;
        $slotWidth = $plotWidth / $count;
        $barWidth = $count <= 4 ? 32 : 22;

        $bars = [];
        foreach (array_values($items) as $index => $item) {
            $c = (int) ($item['created'] ?? 0);
            $u = (int) ($item['updated'] ?? 0);
            $cHeight = ($c / $scaleMax) * $plotHeight;
            $uHeight = ($u / $scaleMax) * $plotHeight;
            $centerX = 48 + ($index * $slotWidth) + ($slotWidth / 2);

            $bars[] = [
                'label' => (string) ($item['label'] ?? ''),
                'created' => $c,
                'updated' => $u,
                'cx' => round($centerX, 1),
                'cX' => round($centerX - $barWidth - 2, 1),
                'cY' => round($baseY - $cHeight, 1),
                'cH' => round(max($cHeight, $c > 0 ? 3 : 0), 1),
                'uX' => round($centerX + 2, 1),
                'uY' => round($baseY - $uHeight, 1),
                'uH' => round(max($uHeight, $u > 0 ? 3 : 0), 1),
                'barWidth' => $barWidth,
                'isPeak' => ($c + $u) === $peakVal && $peakVal > 0,
            ];
        }

        $ticks = [
            $scaleMax,
            (int) ($scaleMax * 0.75),
            (int) ($scaleMax * 0.5),
            (int) ($scaleMax * 0.25),
            0,
        ];

        $totalAll = $totalCreated + $totalUpdated;
        $avg = round($totalAll / $count, 1);

        return [
            'bars' => $bars,
            'ticks' => $ticks,
            'total' => $totalAll,
            'avg' => $avg,
            'peakLabel' => $peakVal > 0 ? "{$peakLabel} ({$peakVal})" : '-',
        ];
    };

    $chart7d = $buildChart($series7d);
    $chart30d = $buildChart($series30d);
@endphp

<article x-data="periodTabs('7d')" class="lg:col-span-2 h-full bg-surface-card border border-outline rounded-ui-lg shadow-sm flex flex-col justify-between overflow-hidden">
    <div class="p-gutter-xl flex flex-col gap-gutter-lg flex-1">
        <div class="flex flex-wrap items-start justify-between gap-gutter-md">
            <div class="flex flex-col gap-gutter-xs">
                <h2 class="font-title text-title-lg text-on-surface-card">{{ $title }}</h2>
                <p class="font-body text-body-sm text-on-surface-muted">{{ $subtitle }}</p>
            </div>

            <div role="tablist" aria-label="Periode grafik" class="inline-flex items-center p-gutter-xs rounded-ui bg-surface-subtle border border-outline gap-gutter-xs">
                <button
                    type="button"
                    role="tab"
                    @click="setPeriod('7d')"
                    :aria-selected="isPeriod('7d').toString()"
                    :class="isPeriod('7d') ? 'bg-primary text-on-primary' : 'text-on-surface-muted hover:text-on-surface'"
                    class="px-gutter-md py-gutter-xs rounded-ui-sm font-label text-label-md transition-colors cursor-pointer"
                >
                    7 Hari
                </button>
                <button
                    type="button"
                    role="tab"
                    @click="setPeriod('30d')"
                    :aria-selected="isPeriod('30d').toString()"
                    :class="isPeriod('30d') ? 'bg-primary text-on-primary' : 'text-on-surface-muted hover:text-on-surface'"
                    class="px-gutter-md py-gutter-xs rounded-ui-sm font-label text-label-md transition-colors cursor-pointer"
                >
                    30 Hari
                </button>
            </div>
        </div>

        <div class="flex items-center gap-gutter-xl">
            <div class="flex items-center gap-gutter-sm">
                <span class="w-3 h-3 rounded-ui-sm bg-primary inline-block shrink-0" aria-hidden="true"></span>
                <span class="font-body text-body-sm text-on-surface-subtle">Data Dibuat</span>
            </div>
            <div class="flex items-center gap-gutter-sm">
                <span class="w-3 h-3 rounded-ui-sm bg-primary-200 inline-block shrink-0" aria-hidden="true"></span>
                <span class="font-body text-body-sm text-on-surface-subtle">Data Diperbarui</span>
            </div>
        </div>

        <div class="w-full pt-gutter-sm">
            @foreach (['7d' => $chart7d, '30d' => $chart30d] as $periodKey => $chart)
                <div x-show="isPeriod('{{ $periodKey }}')" @if ($periodKey !== '7d') x-cloak @endif>
                    <svg viewBox="0 0 640 230" class="w-full h-auto" role="img" aria-label="Grafik batang aktivitas {{ $periodKey }}">
                        @foreach ([20, 65, 110, 155] as $idx => $yPos)
                            <line x1="40" y1="{{ $yPos }}" x2="620" y2="{{ $yPos }}" stroke="#DCE6E1" stroke-width="1" stroke-dasharray="3 3" />
                            <text x="30" y="{{ $yPos + 4 }}" text-anchor="end" fill="#5B6D66" font-family="Instrument Sans, sans-serif" font-size="11" font-weight="500">{{ $chart['ticks'][$idx] }}</text>
                        @endforeach
                        <line x1="40" y1="200" x2="620" y2="200" stroke="#DCE6E1" stroke-width="1" />
                        <text x="30" y="204" text-anchor="end" fill="#5B6D66" font-family="Instrument Sans, sans-serif" font-size="11" font-weight="500">0</text>

                        @foreach ($chart['bars'] as $bar)
                            @if ($bar['cH'] > 0)
                                <rect x="{{ $bar['cX'] }}" y="{{ $bar['cY'] }}" width="{{ $bar['barWidth'] }}" height="{{ $bar['cH'] }}" rx="4" fill="#047857">
                                    <title>{{ $bar['label'] }} - Dibuat: {{ $bar['created'] }}</title>
                                </rect>
                            @endif
                            @if ($bar['uH'] > 0)
                                <rect x="{{ $bar['uX'] }}" y="{{ $bar['uY'] }}" width="{{ $bar['barWidth'] }}" height="{{ $bar['uH'] }}" rx="4" fill="#A7F3D0">
                                    <title>{{ $bar['label'] }} - Diperbarui: {{ $bar['updated'] }}</title>
                                </rect>
                            @endif
                            <text
                                x="{{ $bar['cx'] }}"
                                y="220"
                                text-anchor="middle"
                                fill="{{ $bar['isPeak'] ? '#0F1F1A' : '#5B6D66' }}"
                                font-family="Instrument Sans, sans-serif"
                                font-size="12"
                                font-weight="{{ $bar['isPeak'] ? '600' : '500' }}"
                            >{{ $bar['label'] }}</text>
                        @endforeach
                    </svg>
                </div>
            @endforeach
        </div>
    </div>

    @foreach (['7d' => $chart7d, '30d' => $chart30d] as $periodKey => $chart)
        <div
            x-show="isPeriod('{{ $periodKey }}')"
            @if ($periodKey !== '7d') x-cloak @endif
            class="px-gutter-xl py-gutter-md bg-surface-subtle border-t border-outline grid grid-cols-3 gap-gutter-md"
        >
            <div class="flex flex-col">
                <span class="font-label text-label-sm text-on-surface-muted uppercase">Total Periode</span>
                <span class="font-title text-title-sm text-on-surface-card tabular-nums">{{ $chart['total'] }} Aktivitas</span>
            </div>
            <div class="flex flex-col">
                <span class="font-label text-label-sm text-on-surface-muted uppercase">Rata-rata</span>
                <span class="font-title text-title-sm text-on-surface-card tabular-nums">{{ $chart['avg'] }} / {{ $periodKey === '7d' ? 'Hari' : 'Pekan' }}</span>
            </div>
            <div class="flex flex-col">
                <span class="font-label text-label-sm text-on-surface-muted uppercase">Puncak</span>
                <span class="font-title text-title-sm text-primary tabular-nums truncate">{{ $chart['peakLabel'] }}</span>
            </div>
        </div>
    @endforeach
</article>
