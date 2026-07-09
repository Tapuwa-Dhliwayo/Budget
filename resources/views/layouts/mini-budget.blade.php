<!DOCTYPE html>
<html
    lang="{{ str_replace('_', '-', app()->getLocale()) }}"
    class="{{ $theme['appearance'] === 'dark' ? 'dark' : '' }}"
    data-theme="{{ $themeKey }}"
    style="{{ $themeStyle }}"
>
<head>
    @include('partials.head')
</head>

<body
    class="mb-app-shell theme-{{ str_replace('_', '-', $themeKey) }}"
    data-app-lock-enabled="{{ $appLockEnabled ? 'true' : 'false' }}"
    data-app-lock-timeout="{{ $appLockTimeoutSeconds }}"
    data-app-lock-url="{{ route('app-lock.unlock', ['lock' => 1]) }}"
>
@if (config('nativephp-internal.running'))
    <native:top-bar
        title="{{ $title ?? config('app.name') }}"
        subtitle="{{ $subtitle ?? 'Mini Budget' }}"
        :show-navigation-icon="false"
        :background-color="$theme['native']['top_bar_background']"
        :text-color="$theme['native']['top_bar_text']"
        :elevation="$theme['native']['top_bar_elevation']"
    />

    <native:bottom-nav
        label-visibility="labeled"
        :dark="$theme['native']['bottom_nav_dark']"
        :active-color="$theme['native']['bottom_nav_active']"
    >
        @php
            $items = [
                ['id' => 'home', 'route' => 'dashboard', 'label' => 'Home', 'icon' => 'home'],
                ['id' => 'log', 'route' => 'expenses.index', 'label' => 'Log', 'icon' => 'receipt_long'],
                ['id' => 'plans', 'route' => 'categories.index', 'label' => 'Plans', 'icon' => 'dashboard'],
                ['id' => 'debts', 'route' => 'debts.index', 'label' => 'Debts', 'icon' => 'shield'],
                ['id' => 'more', 'route' => 'more.index', 'label' => 'More', 'icon' => 'more_horiz'],
            ];
        @endphp

        @foreach ($items as $item)
            <native:bottom-nav-item
                id="{{ $item['id'] }}"
                icon="{{ $item['icon'] }}"
                label="{{ $item['label'] }}"
                url="{{ route($item['route']) }}"
                :active="request()->routeIs($item['route'])"
            />
        @endforeach
    </native:bottom-nav>

    <div class="mx-auto flex w-full flex-col px-4 py-4 sm:px-5">
        <main class="flex-1">
            {{ $slot }}
        </main>
    </div>
@else
    <header class="sticky top-0 z-40 border-b border-ra-border bg-ra-surface px-4 py-3">
        <p class="font-display text-sm font-semibold text-ra-text">{{ $title ?? config('app.name') }}</p>
        @isset($subtitle)
            <p class="mt-0.5 font-body text-xs text-ra-text-muted">{{ $subtitle }}</p>
        @endisset
    </header>

    <div class="mx-auto flex w-full flex-col px-4 py-4 pb-24 sm:px-5">
        <main class="flex-1">
            {{ $slot }}
        </main>
    </div>

    <nav class="fixed inset-x-0 bottom-0 z-50 border-t border-ra-border bg-ra-surface">
        <div class="flex items-stretch">
            <a href="{{ route('dashboard') }}" wire:navigate
               class="flex flex-1 flex-col items-center gap-0.5 py-2 transition-colors {{ request()->routeIs('dashboard') ? 'text-ra-primary' : 'text-ra-text-muted' }}">
                <flux:icon.home class="size-5" />
                <span class="font-body text-xs font-medium">Home</span>
            </a>
            <a href="{{ route('expenses.index') }}" wire:navigate
               class="flex flex-1 flex-col items-center gap-0.5 py-2 transition-colors {{ request()->routeIs('expenses.index') ? 'text-ra-primary' : 'text-ra-text-muted' }}">
                <flux:icon.document-text class="size-5" />
                <span class="font-body text-xs font-medium">Log</span>
            </a>
            <a href="{{ route('categories.index') }}" wire:navigate
               class="flex flex-1 flex-col items-center gap-0.5 py-2 transition-colors {{ request()->routeIs('categories.index') ? 'text-ra-primary' : 'text-ra-text-muted' }}">
                <flux:icon.squares-2x2 class="size-5" />
                <span class="font-body text-xs font-medium">Plans</span>
            </a>
            <a href="{{ route('debts.index') }}" wire:navigate
               class="flex flex-1 flex-col items-center gap-0.5 py-2 transition-colors {{ request()->routeIs('debts.index') ? 'text-ra-primary' : 'text-ra-text-muted' }}">
                <flux:icon.shield-check class="size-5" />
                <span class="font-body text-xs font-medium">Debts</span>
            </a>
            <a href="{{ route('more.index') }}" wire:navigate
               class="flex flex-1 flex-col items-center gap-0.5 py-2 transition-colors {{ request()->routeIs('more.index') ? 'text-ra-primary' : 'text-ra-text-muted' }}">
                <flux:icon.ellipsis-horizontal class="size-5" />
                <span class="font-body text-xs font-medium">More</span>
            </a>
        </div>
    </nav>
@endif

@persist('toast')
<flux:toast.group>
    <flux:toast />
</flux:toast.group>
@endpersist

@fluxScripts
</body>
</html>
