@props(['danger' => false])

<button {{ $attributes->merge(['type' => 'button'])->class([
    'cursor-pointer rounded-lg px-2.5 py-1.5 text-xs font-semibold transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-purple-500 disabled:cursor-not-allowed disabled:opacity-50',
    'text-purple-700 hover:bg-purple-50 dark:text-purple-300 dark:hover:bg-purple-900/20' => ! $danger,
    'text-rose-700 hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-900/20' => $danger,
]) }}>{{ $slot }}</button>
