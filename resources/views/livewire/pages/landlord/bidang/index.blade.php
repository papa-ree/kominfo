@use('Bale\Kominfo\KominfoPermissions')
@use('Carbon\Carbon')

<div class="space-y-4">
    <x-core::page-header :title="__('Bidang')" :subtitle="__('Urutan dipakai untuk giliran apel yang pertama kali.')" />

    @canany([KominfoPermissions::PEGAWAI_CREATE, KominfoPermissions::PEGAWAI_UPDATE])
        <x-kominfo::card :title="$bidangId ? __('Ubah bidang') : __('Tambah bidang')" icon="network">
            <form wire:submit="simpan" class="space-y-4">
                <div class="grid gap-4 md:grid-cols-[minmax(0,1fr)_8rem]">
                    <div>
                        <x-core::label for="nama" :value="__('Nama bidang')" />
                        <x-core::input id="nama" type="text" wire:model="nama" maxlength="255" autocomplete="off" />
                        <x-core::input-error for="nama" class="mt-1" />
                    </div>
                    <div>
                        <x-core::label for="urutan" :value="__('Urutan')" />
                        <x-core::input id="urutan" type="number" min="0" max="999" wire:model="urutan" />
                        <x-core::input-error for="urutan" class="mt-1" />
                    </div>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <label class="inline-flex cursor-pointer items-center gap-2.5">
                        <x-core::checkbox wire:model="is_active" />
                        <span class="text-sm text-gray-700 dark:text-gray-300">{{ __('Aktif, ikut giliran apel') }}</span>
                    </label>
                    <div class="flex flex-wrap gap-3">
                        @if ($bidangId)
                            <x-core::secondary-button type="button" wire:click="batal" label="{{ __('Batal') }}" />
                        @endif
                        <x-core::button type="submit" wire:loading.attr="disabled" wire:target="simpan" label="{{ __('Simpan') }}" />
                    </div>
                </div>
            </form>
        </x-kominfo::card>
    @endcanany

    <x-kominfo::card :title="__('Daftar bidang')" icon="list">
        <ul class="divide-y divide-gray-100 dark:divide-gray-700">
            @forelse ($bidangs as $bidang)
                <li wire:key="bidang-{{ $bidang->id }}" class="flex flex-col gap-2 py-3 sm:flex-row sm:items-center sm:justify-between">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2 text-sm font-medium text-gray-900 dark:text-white">
                            {{ $bidang->nama }}
                            @unless ($bidang->is_active)
                                <x-kominfo::badge>{{ __('Nonaktif') }}</x-kominfo::badge>
                            @endunless
                        </div>
                        <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                            {{ __('Kepala: :nama', ['nama' => $bidang->pegawais->first()?->nama ?? __('belum ada')]) }}
                            · {{ __(':jumlah pegawai aktif', ['jumlah' => $bidang->pegawais_count]) }}
                            · {{ __('Apel terakhir terjadwal: :tanggal', ['tanggal' => $bidang->apels_max_tanggal ? Carbon::parse($bidang->apels_max_tanggal)->locale('id')->translatedFormat('j M Y') : '-']) }}
                        </p>
                    </div>
                    <div class="flex items-center gap-1">
                        @can(KominfoPermissions::PEGAWAI_UPDATE)
                            <x-kominfo::link-button wire:click="ubah('{{ $bidang->id }}')">{{ __('Ubah') }}</x-kominfo::link-button>
                        @endcan
                        @can(KominfoPermissions::PEGAWAI_DELETE)
                            <x-kominfo::link-button danger wire:click="hapus('{{ $bidang->id }}')" wire:confirm="{{ __('Hapus bidang ini?') }}">{{ __('Hapus') }}</x-kominfo::link-button>
                        @endcan
                    </div>
                </li>
            @empty
                <li class="py-10 text-center text-sm text-gray-500 dark:text-gray-400">{{ __('Belum ada bidang.') }}</li>
            @endforelse
        </ul>
    </x-kominfo::card>
</div>
