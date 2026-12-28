@props([
    'appName' => null,
    'breadcrumbs' => [],
    'notifications' => [],
])

@php
    $notificationIds = collect($notifications)
        ->pluck('id')
        ->filter()
        ->values()
        ->all();
@endphp

<header class="sticky top-0 z-30 h-16 bg-surface-card border-b border-outline px-3 sm:px-page-margin flex items-center justify-between gap-2 sm:gap-4">
    <div class="flex items-center gap-2 sm:gap-gutter-md min-w-0 flex-1">
        <button
            type="button"
            @click="toggle()"
            class="w-9 h-9 -ml-1.5 rounded-ui inline-flex items-center justify-center text-on-surface-muted hover:text-on-surface-card hover:bg-surface-subtle border border-transparent hover:border-outline transition-colors cursor-pointer shrink-0"
            title="Buka / Tutup Sidebar (Ctrl+B)"
            aria-label="Buka atau tutup sidebar"
        >
            <x-heroicon-o-bars-3 class="w-5 h-5" />
        </button>

        @if (! empty($breadcrumbs))
            <x-ui.breadcrumbs :items="$breadcrumbs" />
        @elseif ($slot->isNotEmpty())
            <div class="min-w-0">{{ $slot }}</div>
        @endif
    </div>

    <div class="flex items-center gap-1.5 sm:gap-gutter-md shrink-0">
        @auth
            @if (auth()->user()->is_portal_admin)
            {{-- Notification Bell with Unread Badge --}}
            <div
                x-data="notificationBell({
                    itemIds: @js($notificationIds),
                    storageKey: @js('workspace_notif_read_' . auth()->id()),
                })"
                @click.outside="close()"
                @keydown.escape.window="close()"
                class="relative"
            >
                <button
                    type="button"
                    @click="toggle()"
                    :aria-expanded="open.toString()"
                    aria-label="Notifikasi"
                    title="Notifikasi"
                    class="relative w-9 h-9 rounded-ui flex items-center justify-center text-on-surface-muted hover:text-on-surface-card hover:bg-surface-subtle border border-transparent hover:border-outline transition-colors cursor-pointer"
                >
                    <x-heroicon-o-bell class="w-5 h-5" />

                    <span
                        x-cloak
                        x-show="unreadCount > 0"
                        x-transition.scale
                        x-text="unreadCount > 9 ? '9+' : unreadCount"
                        class="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 rounded-full bg-primary text-on-primary font-label text-[10px] font-semibold leading-none inline-flex items-center justify-center ring-2 ring-surface-card tabular-nums"
                    ></span>
                </button>

                <div
                    x-cloak
                    x-show="open"
                    x-transition:enter="transition ease-out duration-150"
                    x-transition:enter-start="opacity-0 translate-y-1 scale-95"
                    x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                    x-transition:leave="transition ease-in duration-100"
                    x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                    x-transition:leave-end="opacity-0 translate-y-1 scale-95"
                    class="fixed inset-x-3 top-18 sm:inset-x-auto sm:top-full sm:absolute sm:right-0 z-40 sm:mt-gutter-sm sm:w-96 bg-surface-card border border-outline rounded-ui-lg shadow-xl overflow-hidden"
                >
                    <div class="px-gutter-lg py-gutter-md bg-surface-subtle border-b border-outline flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="font-title text-title-sm text-on-surface-card">Notifikasi</span>
                            <span
                                x-cloak
                                x-show="unreadCount > 0"
                                x-text="unreadCount + ' baru'"
                                class="px-2 py-0.5 rounded-full bg-primary-container text-on-primary-container font-label text-[11px] font-semibold tabular-nums"
                            ></span>
                        </div>

                        <button
                            x-cloak
                            x-show="unreadCount > 0"
                            type="button"
                            @click="markAllRead()"
                            class="font-label text-label-md text-primary hover:text-primary-hover hover:underline cursor-pointer"
                        >
                            Tandai dibaca
                        </button>
                    </div>

                    <div class="max-h-80 overflow-y-auto divide-y divide-outline">
                        @forelse ($notifications as $notif)
                            @php
                                $event = $notif['event'] ?? 'created_by';
                                $iconStyle = match ($event) {
                                    'deleted_by' => 'bg-crimson-container text-crimson',
                                    'updated_by' => 'bg-info-container text-info',
                                    default => 'bg-emerald-container text-emerald',
                                };
                                $href = $notif['url'] ?? null;
                            @endphp

                            @if ($href)
                                <a
                                    href="{{ $href }}"
                                    @click="markRead('{{ $notif['id'] }}')"
                                    class="px-gutter-lg py-gutter-md flex items-start gap-gutter-md hover:bg-surface-subtle transition-colors"
                                >
                            @else
                                <div
                                    @click="markRead('{{ $notif['id'] }}')"
                                    class="px-gutter-lg py-gutter-md flex items-start gap-gutter-md hover:bg-surface-subtle transition-colors cursor-pointer"
                                >
                            @endif
                                <span class="w-8 h-8 rounded-ui flex items-center justify-center shrink-0 {{ $iconStyle }}">
                                    @if ($event === 'deleted_by')
                                        <x-heroicon-o-trash class="w-4 h-4" />
                                    @elseif ($event === 'updated_by')
                                        <x-heroicon-o-pencil-square class="w-4 h-4" />
                                    @else
                                        <x-heroicon-o-plus-circle class="w-4 h-4" />
                                    @endif
                                </span>

                                <div class="flex-1 min-w-0">
                                    <p class="font-body text-body-sm text-on-surface-card leading-snug">
                                        <span class="font-semibold">{{ $notif['actor'] }}</span>
                                        {{ $notif['verb'] }}
                                        <span class="font-medium text-primary">{{ $notif['target'] }}</span>
                                    </p>
                                    <div class="mt-1 flex items-center gap-2 text-on-surface-muted font-body text-xs">
                                        @if (! empty($notif['resource']))
                                            <span class="px-1.5 py-0.5 rounded bg-surface-subtle border border-outline text-[11px]">{{ $notif['resource'] }}</span>
                                        @endif
                                        <span class="tabular-nums">{{ $notif['timeHuman'] }}</span>
                                    </div>
                                </div>

                                <span
                                    x-show="isUnread('{{ $notif['id'] }}')"
                                    class="w-2 h-2 rounded-full bg-primary shrink-0 mt-1.5"
                                    aria-hidden="true"
                                ></span>
                            @if ($href)
                                </a>
                            @else
                                </div>
                            @endif
                        @empty
                            <div class="px-gutter-lg py-8 text-center">
                                <x-heroicon-o-bell-slash class="w-8 h-8 mx-auto text-on-surface-muted/70 mb-2" />
                                <p class="font-body text-body-sm text-on-surface-muted">Belum ada notifikasi terbaru.</p>
                            </div>
                        @endforelse
                    </div>

                    @if (\Illuminate\Support\Facades\Route::has('dashboard'))
                        <div class="px-gutter-lg py-gutter-sm bg-surface-subtle border-t border-outline text-center">
                            <a
                                href="{{ route('dashboard') }}"
                                class="font-label text-label-md text-primary hover:text-primary-hover hover:underline"
                            >
                                Lihat ringkasan aktivitas &rarr;
                            </a>
                        </div>
                    @endif
                </div>
            </div>
            @endif

            {{-- User Profile Dropdown --}}
            <div
                x-data="{ userMenuOpen: false }"
                @click.outside="userMenuOpen = false"
                @keydown.escape.window="userMenuOpen = false"
                class="relative"
            >
                <button
                    type="button"
                    @click="userMenuOpen = ! userMenuOpen"
                    class="flex items-center gap-1.5 sm:gap-gutter-md p-1 sm:pl-gutter-xs sm:pr-gutter-sm sm:py-gutter-xs rounded-full border border-outline bg-surface-card hover:bg-surface-subtle transition-colors cursor-pointer"
                    :aria-expanded="userMenuOpen.toString()"
                >
                    <span class="w-8 h-8 rounded-full bg-primary text-on-primary font-label text-label-md inline-flex items-center justify-center shrink-0">
                        {{ strtoupper(substr((string) auth()->user()->name, 0, 1)) }}
                    </span>
                    <span class="hidden sm:flex flex-col items-start text-left">
                        <span class="font-title text-title-sm text-on-surface-card leading-tight max-w-36 truncate">{{ auth()->user()->name }}</span>
                        <span class="font-label text-label-sm text-on-surface-muted leading-tight">
                            {{ auth()->user()->is_portal_admin ? 'Portal Admin' : 'Pengguna SSO' }}
                        </span>
                    </span>
                    <x-heroicon-o-chevron-down class="hidden sm:block w-4 h-4 text-on-surface-muted" />
                </button>

                <div
                    x-cloak
                    x-show="userMenuOpen"
                    x-transition
                    class="absolute right-0 z-40 mt-gutter-sm w-56 max-w-[calc(100vw-1.5rem)] bg-surface-card border border-outline rounded-ui-lg shadow-lg py-gutter-xs"
                >
                    <div class="px-gutter-lg py-gutter-sm border-b border-outline">
                        <p class="font-label text-label-md text-on-surface-card truncate">{{ auth()->user()->name }}</p>
                        @if (auth()->user()->username)
                            <p class="font-mono text-mono-sm text-primary truncate">{{ '@' . auth()->user()->username }}</p>
                        @endif
                        <p class="font-body text-body-sm text-on-surface-muted truncate">{{ auth()->user()->email }}</p>
                    </div>

                    <div class="py-gutter-xs">
                        @if (\Illuminate\Support\Facades\Route::has('profile.show'))
                            <a
                                href="{{ route('profile.show') }}"
                                class="flex items-center gap-gutter-md px-gutter-lg py-gutter-sm font-body text-body-sm text-on-surface-card hover:bg-surface-subtle transition-colors"
                            >
                                <x-heroicon-o-user class="w-4 h-4 text-on-surface-muted" />
                                <span>Profil Saya</span>
                            </a>
                        @endif

                        @if (\Illuminate\Support\Facades\Route::has('logout'))
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button
                                    type="submit"
                                    class="w-full flex items-center gap-gutter-md px-gutter-lg py-gutter-sm font-label text-label-lg text-crimson hover:bg-crimson-container/40 transition-colors text-left cursor-pointer"
                                >
                                    <x-heroicon-o-arrow-right-start-on-rectangle class="w-4 h-4 text-crimson" />
                                    <span>Keluar</span>
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        @else
            @if (\Illuminate\Support\Facades\Route::has('login'))
                <div class="flex items-center gap-gutter-sm">
                    <x-ui.button :href="route('login')" variant="outline" size="sm">
                        Masuk
                    </x-ui.button>
                    @if (\Illuminate\Support\Facades\Route::has('register'))
                        <x-ui.button :href="route('register')" variant="primary" size="sm">
                            Daftar
                        </x-ui.button>
                    @endif
                </div>
            @endif
        @endauth
    </div>
</header>
