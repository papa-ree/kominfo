@use('Bale\Kominfo\Enums\PeranApel')
@use('Bale\Kominfo\KominfoPermissions')

<tr wire:key="pegawai-row-{{ $record->getKey() }}"
    class="hover:bg-gray-50/80 dark:hover:bg-gray-800/50 transition-colors duration-150">
    <td class="px-4 py-3.5 w-full max-w-0 sm:max-w-none sm:w-auto">
        <div class="flex flex-wrap items-center gap-2 text-sm font-medium text-gray-900 dark:text-gray-100">
            {{ $record->nama }}
            @if ($record->is_kepala)
                <x-kominfo::badge tone="aktif">{{ __('Kepala bidang') }}</x-kominfo::badge>
            @endif
            @unless ($record->is_active)
                <x-kominfo::badge>{{ __('Nonaktif') }}</x-kominfo::badge>
            @endunless
        </div>
        <div class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">{{ $record->bidang->nama }}</div>
    </td>

    <td class="px-4 py-3.5 hidden lg:table-cell">
        <div class="text-sm text-gray-700 dark:text-gray-300">
            @if ($record->is_kepala)
                {{ PeranApel::Pembina->label() }}
            @else
                {{ collect(PeranApel::petugas())->filter(fn ($p) => $record->bolehPeran($p))->map->label()->implode(', ') ?: __('Tidak ikut bertugas') }}
            @endif
        </div>
    </td>

    <td class="px-4 py-3.5 hidden md:table-cell">
        <div class="text-sm text-gray-700 dark:text-gray-300">
            {{ $record->ikut_pengingat ? $record->nomorTersamar() : '-' }}
        </div>
    </td>

    <td class="px-4 py-3.5 hidden sm:table-cell">
        <div class="text-sm tabular-nums text-gray-700 dark:text-gray-300">{{ $record->tugas_count }}</div>
    </td>

    <td class="px-4 py-3.5 whitespace-nowrap w-px">
        <livewire:core.shared-components.item-actions
            :editUrl="auth()->user()?->can(KominfoPermissions::PEGAWAI_UPDATE) ? route('kominfo.pegawai.edit', $record->id) : null"
            :deleteId="auth()->user()?->can(KominfoPermissions::PEGAWAI_DELETE) ? $record->id : null"
            deleteEvent="deletePegawaiKominfo"
            confirmMessage="{{ __('Riwayat tugas apelnya ikut kosong. Kalau hanya pindah atau pensiun, nonaktifkan saja.') }}"
            wire:key="item-actions-{{ $record->id }}" />
    </td>
</tr>
