@props(['title', 'subtitle' => null, 'icon' => 'list', 'compact' => false])

<div {{ $attributes->merge(['class' => 'rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800']) }}>
    <div @class(['flex flex-col border-b border-gray-200 dark:border-gray-700 sm:flex-row sm:items-center sm:justify-between', $compact ? 'gap-2 px-4 py-2.5' : 'gap-3 px-5 py-4'])>
        <div class="flex items-center gap-3">
            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300">
                <x-dynamic-component :component="'lucide-'.$icon" class="size-4" />
            </div>
            <div class="min-w-0">
                <h2 class="text-sm font-semibold text-gray-900 dark:text-white">{{ $title }}</h2>
                @if ($subtitle)
                    <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">{{ $subtitle }}</p>
                @endif
            </div>
        </div>
        @isset($action)
            <div class="flex shrink-0 flex-wrap items-center gap-2 self-start sm:self-auto">{{ $action }}</div>
        @endisset
    </div>
    <div class="{{ $compact ? 'px-4 py-2.5' : 'p-4 sm:p-5' }}">{{ $slot }}</div>
</div>
