@php
    use App\Enums\FieldType;
    use App\Enums\ProjectRole;
    use App\Support\Crud\Formatters;
    use Illuminate\Support\Facades\Route;
    use Illuminate\Support\Str;

    $breadcrumbs = array_values(array_filter([
        ['label' => 'Beranda', 'url' => url('/')],
        $definition->group ? ['label' => $definition->group] : null,
        ['label' => $definition->pluralLabel, 'url' => route($namePrefix . 'index')],
        ['label' => 'Detail ' . $definition->label],
    ]));

    $detailFields = $definition->detailFields();
    $businessFields = array_filter(
        $detailFields,
        static fn ($field): bool => ! $field->isAudit && ! $field->isPrimary && $field->name !== 'client_secret'
    );

    $rowActions = array_filter(
        $definition->actions,
        static fn ($action): bool => $action->supportsRow
    );

    $isTrashed = method_exists($record, 'trashed') && $record->trashed();
    $clientSecret = (string) ($record->client_secret ?? '');

    $envSnippet = implode("\n", [
        'CRUD_AUTH_ENABLED=true',
        'CRUD_AUTH_ROUTES=false',
        '',
        'SSO_PORTAL_URL=' . url('/'),
        'SSO_PROJECT_SLUG=' . $record->slug,
        'SSO_CLIENT_KEY=' . $record->client_key,
        'SSO_CLIENT_SECRET=' . $clientSecret,
        'SSO_CALLBACK_URL=' . $record->sso_callback_url,
    ]);

    $creatorName = $definition->usesAuditTrail ? ($record->creator?->name ?? 'Sistem') : 'Sistem';
    $updaterName = $definition->usesAuditTrail ? ($record->updater?->name ?? null) : null;
    $deleterName = $definition->usesAuditTrail ? ($record->deleter?->name ?? null) : null;
    $projectUsers = $record->projectUsers;
@endphp

<x-layout.app :title="'Detail ' . $definition->label" :sidebar-items="$sidebarItems" :breadcrumbs="$breadcrumbs">
    <div class="space-y-gutter-xl">
        <x-ui.page-header :title="'Detail ' . $definition->label">
            <x-slot:subtitleSlot>
                <p class="mt-0.5 font-body text-body-md text-on-surface-muted flex flex-wrap items-center gap-1.5">
                    <span>{{ $record->name }}</span>
                    <span aria-hidden="true">·</span>
                    <span class="font-mono text-mono-sm text-on-surface-subtle">{{ $record->slug }}</span>
                </p>
            </x-slot:subtitleSlot>

            <x-slot:actions>
                <x-ui.button
                    :href="route($namePrefix . 'index', $isTrashed ? ['trashed' => 1] : [])"
                    variant="outline"
                    icon="heroicon-o-arrow-left"
                >
                    Kembali
                </x-ui.button>

                @if ($isTrashed)
                    @if ($definition->allowsAction('restore'))
                        <x-ui.button
                            variant="primary"
                            icon="heroicon-o-arrow-uturn-left"
                            x-on:click="$dispatch('open-confirm', {
                                title: 'Pulihkan Project?',
                                message: 'Data project akan dikembalikan ke daftar aktif.',
                                confirmText: 'Pulihkan',
                                variant: 'primary',
                                method: 'POST',
                                action: '{{ route($namePrefix . 'restore', $record->getKey()) }}'
                            })"
                        >
                            Pulihkan
                        </x-ui.button>
                    @endif

                    @if ($definition->allowsAction('forceDestroy'))
                        <x-ui.button
                            variant="danger-outline"
                            icon="heroicon-o-trash"
                            x-on:click="$dispatch('open-confirm', {
                                title: 'Hapus Permanen?',
                                message: 'Project yang dihapus permanen tidak dapat dikembalikan.',
                                confirmText: 'Hapus Permanen',
                                variant: 'danger',
                                method: 'DELETE',
                                action: '{{ route($namePrefix . 'force-destroy', $record->getKey()) }}'
                            })"
                        >
                            Hapus Permanen
                        </x-ui.button>
                    @endif
                @else
                    @foreach ($rowActions as $rowAction)
                        @if ($rowAction->requiresConfirmation)
                            <x-ui.button
                                :variant="$rowAction->variant"
                                :icon="$rowAction->icon"
                                x-on:click="$dispatch('open-confirm', {
                                    title: '{{ $rowAction->label }}?',
                                    message: '{{ $rowAction->confirmMessage ?? 'Lanjutkan aksi ini?' }}',
                                    confirmText: '{{ $rowAction->label }}',
                                    variant: '{{ $rowAction->variant }}',
                                    method: 'POST',
                                    action: '{{ route($namePrefix . 'action', [$rowAction->name, $record->getKey()]) }}'
                                })"
                            >
                                {{ $rowAction->label }}
                            </x-ui.button>
                        @else
                            <form action="{{ route($namePrefix . 'action', [$rowAction->name, $record->getKey()]) }}" method="POST" class="inline">
                                @csrf
                                <x-ui.button type="submit" :variant="$rowAction->variant" :icon="$rowAction->icon">
                                    {{ $rowAction->label }}
                                </x-ui.button>
                            </form>
                        @endif
                    @endforeach

                    @if ($definition->allowsAction('edit'))
                        <x-ui.button :href="route($namePrefix . 'edit', $record->getKey())" variant="primary" icon="heroicon-o-pencil-square">
                            Ubah
                        </x-ui.button>
                    @endif

                    @if ($definition->allowsAction('destroy'))
                        <x-ui.button
                            variant="danger-outline"
                            icon="heroicon-o-trash"
                            x-on:click="$dispatch('open-confirm', {
                                title: 'Hapus Project?',
                                message: 'Apakah Anda yakin ingin menghapus project ini?',
                                confirmText: 'Hapus',
                                variant: 'danger',
                                method: 'DELETE',
                                action: '{{ route($namePrefix . 'destroy', $record->getKey()) }}'
                            })"
                        >
                            Hapus
                        </x-ui.button>
                    @endif
                @endif
            </x-slot:actions>
        </x-ui.page-header>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-gutter-xl items-start">
            {{-- Left 2/3 Column: Project Info, SSO Client Credentials, and Assigned Users --}}
            <div class="lg:col-span-2 space-y-gutter-xl">
                <section class="bg-surface-card border border-outline rounded-ui-lg shadow-sm overflow-hidden">
                    <div class="px-4 py-gutter-md sm:px-gutter-xl sm:py-gutter-lg border-b border-outline flex flex-wrap items-center justify-between gap-gutter-sm sm:gap-gutter-md">
                        <h2 class="font-title text-title-lg text-on-surface-card">Informasi Project</h2>

                        @if ($isTrashed)
                            <x-ui.badge :dot="true" variant="danger">Di Tempat Sampah</x-ui.badge>
                        @else
                            <x-ui.badge :dot="true" :variant="$record->is_active ? 'success' : 'neutral'">
                                {{ Formatters::booleanLabel($record->is_active) }}
                            </x-ui.badge>
                        @endif
                    </div>

                    <div class="px-4 py-gutter-md sm:px-gutter-xl sm:py-gutter-lg border-b border-outline flex flex-wrap items-center gap-gutter-md sm:gap-gutter-xl bg-surface-subtle/40">
                        <div class="w-16 h-16 rounded-ui-lg border border-outline bg-primary-container/50 flex items-center justify-center shrink-0">
                            <x-ui.icon :name="$record->icon" class="w-8 h-8 text-primary" />
                        </div>

                        <div class="flex flex-col gap-gutter-xs min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-gutter-sm">
                                <span class="font-mono text-mono-sm px-gutter-sm py-0.5 rounded-ui bg-surface-card border border-outline text-on-surface-muted">
                                    SLUG: {{ $record->slug }}
                                </span>
                                @if ($record->base_url)
                                    <a href="{{ $record->base_url }}" target="_blank" rel="noopener noreferrer" class="font-label text-label-md text-primary hover:underline inline-flex items-center gap-1">
                                        <span>{{ $record->base_url }}</span>
                                        <x-heroicon-o-arrow-top-right-on-square class="w-3.5 h-3.5" />
                                    </a>
                                @endif
                            </div>

                            <h3 class="font-headline text-headline-md text-on-surface-card break-words">
                                {{ $record->name }}
                            </h3>
                        </div>
                    </div>

                    <dl class="p-4 sm:p-gutter-xl grid grid-cols-1 sm:grid-cols-2 gap-x-gutter-xl gap-y-gutter-lg">
                        @foreach ($businessFields as $field)
                            @php($val = $record->getAttribute($field->name))
                            @php($isFullSpan = in_array($field->type, [FieldType::Textarea, FieldType::Wysiwyg], true) || in_array($field->name, ['base_url', 'sso_callback_url'], true))
                            <div @class([
                                'flex flex-col gap-gutter-xs',
                                'sm:col-span-2 pt-gutter-sm border-t border-outline' => $isFullSpan,
                            ])>
                                <dt class="font-label text-label-md text-on-surface-muted">{{ $field->label }}</dt>
                                <dd class="font-body text-body-md text-on-surface-card break-all">
                                    @if ($field->type === FieldType::Switch || $field->type === FieldType::Checkbox)
                                        <x-ui.badge :dot="true" :variant="$val ? 'success' : 'neutral'">
                                            {{ Formatters::booleanLabel($val) }}
                                        </x-ui.badge>
                                    @elseif (in_array($field->name, ['slug', 'client_key', 'icon', 'base_url', 'sso_callback_url'], true))
                                        <span class="font-mono text-mono-sm text-on-surface-card">{{ $val !== null && $val !== '' ? $val : '-' }}</span>
                                    @elseif ($field->type === FieldType::Textarea)
                                        <p class="text-on-surface-subtle leading-relaxed whitespace-pre-line break-normal">{{ $val !== null && $val !== '' ? $val : '-' }}</p>
                                    @else
                                        <span class="font-medium text-on-surface-card">{{ $val !== null && $val !== '' ? $val : '-' }}</span>
                                    @endif
                                </dd>
                            </div>
                        @endforeach
                    </dl>
                </section>

                {{-- SSO Client Integration Credentials Card --}}
                <section
                    x-data="{
                        revealSecret: false,
                        copiedKey: '',
                        clientKey: @js((string) $record->client_key),
                        clientSecret: @js($clientSecret),
                        envSnippet: @js($envSnippet),
                        copyText(value, label) {
                            if (! navigator.clipboard) {
                                return;
                            }
                            navigator.clipboard.writeText(value);
                            this.copiedKey = label;
                            setTimeout(() => {
                                if (this.copiedKey === label) {
                                    this.copiedKey = '';
                                }
                            }, 2000);
                        }
                    }"
                    class="bg-surface-card border border-outline rounded-ui-lg shadow-sm overflow-hidden"
                >
                    <div class="px-4 py-gutter-md sm:px-gutter-xl sm:py-gutter-lg border-b border-outline flex flex-wrap items-center justify-between gap-gutter-sm">
                        <div class="flex items-center gap-gutter-sm">
                            <x-heroicon-o-shield-check class="w-5 h-5 text-primary" />
                            <h2 class="font-title text-title-lg text-on-surface-card">Integrasi SSO Client</h2>
                        </div>
                        <span class="font-label text-label-sm px-2.5 py-0.5 rounded-full bg-primary-container text-on-primary-container">
                            Khusus Portal Admin
                        </span>
                    </div>

                    <div class="p-4 sm:p-gutter-xl space-y-gutter-lg">
                        <div class="grid grid-cols-1 gap-gutter-md">
                            <div class="flex flex-col gap-gutter-xs">
                                <span class="font-label text-label-md text-on-surface-muted">Client Key</span>
                                <div class="flex items-center justify-between gap-2 px-gutter-md py-gutter-sm rounded-ui bg-surface-subtle border border-outline">
                                    <code class="font-mono text-mono-sm text-on-surface-card break-all">{{ $record->client_key }}</code>
                                    <button
                                        type="button"
                                        @click="copyText(clientKey, 'key')"
                                        class="px-2.5 py-1 rounded-ui-sm border border-outline-strong bg-surface-card hover:bg-surface-muted font-label text-label-md text-on-surface-card shrink-0 cursor-pointer transition-colors"
                                    >
                                        <span x-text="copiedKey === 'key' ? 'Tersalin!' : 'Salin'"></span>
                                    </button>
                                </div>
                            </div>

                            <div class="flex flex-col gap-gutter-xs">
                                <span class="font-label text-label-md text-on-surface-muted">Client Secret</span>
                                <div class="flex flex-wrap sm:flex-nowrap items-center justify-between gap-2 px-gutter-md py-gutter-sm rounded-ui bg-surface-subtle border border-outline">
                                    <code
                                        class="font-mono text-mono-sm text-on-surface-card break-all flex-1"
                                        x-text="revealSecret ? clientSecret : '••••••••••••••••••••••••••••••••••••••••'"
                                    ></code>
                                    <div class="flex items-center gap-1.5 shrink-0">
                                        <button
                                            type="button"
                                            @click="revealSecret = ! revealSecret"
                                            class="px-2.5 py-1 rounded-ui-sm border border-outline-strong bg-surface-card hover:bg-surface-muted font-label text-label-md text-on-surface-card cursor-pointer transition-colors"
                                        >
                                            <span x-text="revealSecret ? 'Sembunyikan' : 'Tampilkan'"></span>
                                        </button>
                                        <button
                                            type="button"
                                            @click="copyText(clientSecret, 'secret')"
                                            class="px-2.5 py-1 rounded-ui-sm border border-outline-strong bg-surface-card hover:bg-surface-muted font-label text-label-md text-on-surface-card cursor-pointer transition-colors"
                                        >
                                            <span x-text="copiedKey === 'secret' ? 'Tersalin!' : 'Salin'"></span>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="pt-gutter-md border-t border-outline space-y-gutter-sm">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-label text-label-md text-on-surface-muted">Cuplikan Konfigurasi <code>.env</code> Web Tujuan</span>
                                <button
                                    type="button"
                                    @click="copyText(envSnippet, 'env')"
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-ui-sm border border-outline-strong bg-surface-card hover:bg-surface-subtle font-label text-label-md text-primary cursor-pointer transition-colors"
                                >
                                    <x-heroicon-o-clipboard-document class="w-3.5 h-3.5" />
                                    <span x-text="copiedKey === 'env' ? 'Snippet Tersalin!' : 'Salin .env'"></span>
                                </button>
                            </div>
                            <pre class="p-gutter-md rounded-ui bg-sidebar-bg text-on-sidebar border border-sidebar-border font-mono text-mono-sm overflow-x-auto leading-relaxed">{{ $envSnippet }}</pre>
                        </div>
                    </div>
                </section>

                {{-- Assigned Users Card --}}
                <x-ui.card :title="'Hak Akses Pengguna (' . $projectUsers->count() . ')'" :padding="false">
                    @if (Route::has('crud.project-users.create') && ! $isTrashed)
                        <x-slot:actions>
                            <x-ui.button :href="route('crud.project-users.create')" size="sm" variant="outline" icon="heroicon-o-plus">
                                Tambah Akses
                            </x-ui.button>
                        </x-slot:actions>
                    @endif

                    @if ($projectUsers->isEmpty())
                        <div class="p-4 sm:p-gutter-xl">
                            <p class="font-body text-body-sm text-on-surface-muted">Belum ada pengguna yang diberi hak akses ke project ini.</p>
                        </div>
                    @else
                        <ul class="divide-y divide-outline">
                            @foreach ($projectUsers->take(20) as $assignment)
                                @php($assignedUser = $assignment->user)
                                @php($roleLabel = $assignment->role instanceof ProjectRole ? $assignment->role->label() : (string) $assignment->role)
                                <li class="px-4 sm:px-gutter-xl py-3 flex flex-wrap items-center justify-between gap-gutter-md hover:bg-surface-subtle/40 transition-colors">
                                    <div class="flex flex-col min-w-0">
                                        <span class="font-title text-title-sm text-on-surface-card truncate">
                                            {{ $assignedUser?->name ?? 'Pengguna Terhapus' }}
                                        </span>
                                        <span class="font-mono text-mono-sm text-on-surface-muted truncate">
                                            {{ $assignedUser?->username ? '@' . $assignedUser->username : ($assignedUser?->email ?? '-') }}
                                        </span>
                                    </div>
                                    <div class="flex items-center gap-gutter-sm shrink-0">
                                        <x-ui.badge variant="info">{{ $roleLabel }}</x-ui.badge>
                                        <x-ui.badge :dot="true" :variant="$assignment->is_active ? 'success' : 'neutral'">
                                            {{ Formatters::booleanLabel($assignment->is_active) }}
                                        </x-ui.badge>
                                        @if (Route::has('crud.project-users.edit'))
                                            <a
                                                href="{{ route('crud.project-users.edit', $assignment->getKey()) }}"
                                                title="Ubah Akses"
                                                class="w-7 h-7 rounded-ui flex items-center justify-center text-on-surface-muted hover:text-primary hover:bg-primary-container/40 transition-colors"
                                            >
                                                <x-heroicon-o-pencil-square class="w-4 h-4" />
                                            </a>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-ui.card>
            </div>

            {{-- Right 1/3 Column: Metadata & Audit Trail --}}
            <aside class="lg:col-span-1 bg-surface-card border border-outline rounded-ui-lg shadow-sm overflow-hidden">
                <div class="px-gutter-xl py-gutter-lg bg-surface-subtle border-b border-outline">
                    <h2 class="font-title text-title-lg text-on-surface-card">Metadata &amp; Audit Trail</h2>
                </div>

                <div class="p-gutter-xl flex flex-col gap-gutter-xl">
                    <div class="flex flex-col gap-gutter-xs">
                        <span class="font-label text-label-md text-on-surface-muted">UUID Project</span>
                        <div class="px-gutter-md py-gutter-sm rounded-ui bg-surface-subtle border border-outline">
                            <span class="font-mono text-mono-sm text-on-surface-card break-all">{{ $record->getKey() }}</span>
                        </div>
                    </div>

                    @if ($definition->usesAuditTrail || $record->getAttribute('created_at'))
                        <div class="flex flex-col gap-gutter-sm pt-gutter-md border-t border-outline">
                            <span class="font-label text-label-md text-on-surface-muted">Dibuat Oleh</span>
                            <div class="flex items-center gap-gutter-md">
                                <span class="w-8 h-8 rounded-full bg-primary text-on-primary flex items-center justify-center shrink-0 font-label text-label-md">
                                    {{ Str::upper(Str::substr((string) $creatorName, 0, 1)) }}
                                </span>
                                <div class="flex flex-col min-w-0">
                                    <span class="font-title text-title-sm text-on-surface-card truncate">{{ $creatorName }}</span>
                                    <span class="font-body text-body-sm text-on-surface-muted tabular-nums">
                                        {{ Formatters::datetime($record->getAttribute('created_at')) }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    @endif

                    @if ($definition->usesAuditTrail || $record->getAttribute('updated_at'))
                        <div class="flex flex-col gap-gutter-sm pt-gutter-md border-t border-outline">
                            <span class="font-label text-label-md text-on-surface-muted">Diubah Oleh</span>
                            <div class="flex items-center gap-gutter-md">
                                <span class="w-8 h-8 rounded-full bg-deep-pine-container text-on-deep-pine-container flex items-center justify-center shrink-0 font-label text-label-md">
                                    {{ Str::upper(Str::substr((string) ($updaterName ?: $creatorName), 0, 1)) }}
                                </span>
                                <div class="flex flex-col min-w-0">
                                    <span class="font-title text-title-sm text-on-surface-card truncate">{{ $updaterName ?: '-' }}</span>
                                    <span class="font-body text-body-sm text-on-surface-muted tabular-nums">
                                        {{ Formatters::datetime($record->getAttribute('updated_at')) }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    @endif

                    @if ($definition->usesSoftDeletes && $record->getAttribute('deleted_at'))
                        <div class="flex flex-col gap-gutter-sm pt-gutter-md border-t border-outline">
                            <span class="font-label text-label-md text-crimson">Dihapus Oleh</span>
                            <div class="flex items-center gap-gutter-md">
                                <span class="w-8 h-8 rounded-full bg-crimson-container text-on-crimson-container flex items-center justify-center shrink-0 font-label text-label-md">
                                    {{ Str::upper(Str::substr((string) ($deleterName ?: 'S'), 0, 1)) }}
                                </span>
                                <div class="flex flex-col min-w-0">
                                    <span class="font-title text-title-sm text-crimson truncate">{{ $deleterName ?: 'Sistem' }}</span>
                                    <span class="font-body text-body-sm text-crimson/80 tabular-nums">
                                        {{ Formatters::datetime($record->getAttribute('deleted_at')) }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </aside>
        </div>
    </div>

    <x-ui.confirm-dialog />
</x-layout.app>
