@props(['tone' => 'netral'])

<span {{ $attributes->class([
    'inline-flex items-center rounded-md border px-2 py-0.5 text-xs font-medium',
    'bg-teal-50 text-teal-700 border-teal-100 dark:bg-teal-900/20 dark:text-teal-300 dark:border-teal-800/40' => $tone === 'aktif',
    'bg-amber-50 text-amber-700 border-amber-100 dark:bg-amber-900/20 dark:text-amber-400 dark:border-amber-800/40' => $tone === 'perhatian',
    'bg-rose-50 text-rose-700 border-rose-100 dark:bg-rose-900/20 dark:text-rose-400 dark:border-rose-800/40' => $tone === 'gagal',
    'bg-gray-100 text-gray-600 border-gray-200 dark:bg-gray-700 dark:text-gray-300 dark:border-gray-600' => $tone === 'netral',
]) }}>{{ $slot }}</span>
