@use('Bale\Kominfo\Enums\PeranApel')
@use('Bale\Kominfo\KominfoPermissions')

<div class="space-y-3">
    <x-core::page-header
        :title="__('Petugas Apel')"
        :subtitle="__('Satu bidang bertugas setiap Senin, semua petugas dari bidang itu. Staf yang paling jarang bertugas didahulukan.')">
        <x-slot name="action">
            @can(KominfoPermissions::APEL_UPDATE)
                <x-core::button type="button" wire:click="susun" wire:loading.attr="disabled" wire:target="susun" label="{{ __('Susun Ulang') }}">
                    <x-slot name="icon"><x-lucide-refresh-cw class="size-4" /></x-slot>
                </x-core::button>
            @endcan
        </x-slot>
    </x-core::page-header>

    @forelse ($this->apels as $apel)
        @php($susunan = $apel->susunan())
        @php($kosong = collect($susunan)->whereNull('pegawai')->count())
        <x-kominfo::card
            wire:key="apel-{{ $apel->tanggal }}"
            :title="$apel->hari()->locale('id')->translatedFormat('l, j F Y')"
            :subtitle="__('Bidang bertugas: :bidang', ['bidang' => $apel->bidang->nama])"
            icon="flag"
            compact>
            <x-slot name="action">
                @if ($apel->dikabarkan_at)
                    <x-kominfo::badge tone="aktif">{{ __('Sudah dikabarkan') }}</x-kominfo::badge>
                @endif
                @if ($apel->is_terkunci)
                    <x-kominfo::badge>{{ __('Diubah admin') }}</x-kominfo::badge>
                @endif
                @can(KominfoPermissions::APEL_UPDATE)
                    <x-kominfo::link-button wire:click="bukaTunda('{{ $apel->tanggal }}')">{{ __('Tunda bidang') }}</x-kominfo::link-button>
                    <x-core::confirm-dialog
                        :title="__('Kirim notifikasi sekarang?')"
                        :message="__('Dikirim ke semua grup aktif dan petugas yang punya nomor. Setelah itu jadwal ini tidak disusun ulang otomatis.')
                            .($kosong ? ' '.__(':jumlah peran masih kosong.', ['jumlah' => $kosong]) : '')"
                        :confirmLabel="__('Kirim')"
                        :action="'kirim(\''.$apel->tanggal.'\')'">
                        <x-slot name="trigger">
                            <x-kominfo::link-button class="inline-flex items-center gap-1.5 border border-purple-200 dark:border-purple-800/40">
                                <x-lucide-send class="size-3.5" aria-hidden="true" />{{ __('Kirim notifikasi') }}
                            </x-kominfo::link-button>
                        </x-slot>
                    </x-core::confirm-dialog>
                @endcan
            </x-slot>

            @if ($apel->bidangDitunda)
                <p class="mb-2 text-xs text-gray-500 dark:text-gray-400">
                    {{ __('Menggantikan :bidang. Alasan: :alasan', ['bidang' => $apel->bidangDitunda->nama, 'alasan' => $apel->alasan_tunda]) }}
                </p>
            @endif

            <ul class="grid gap-x-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($susunan as $petugas)
                    <li wire:key="petugas-{{ $apel->tanggal }}-{{ $petugas->peran->value }}" class="flex items-center justify-between gap-2 py-1">
                        <div class="min-w-0">
                            <p class="text-xs text-gray-500 dark:text-gray-400">{{ $petugas->peran->label() }}</p>
                            <div class="flex flex-wrap items-center gap-x-2 gap-y-1 text-sm font-medium text-gray-900 dark:text-white">
                                @if ($petugas->pegawai)
                                    <span class="min-w-0 break-words">{{ $petugas->pegawai->nama }}</span>
                                    @if ($petugas->pegawai->bidang_id !== $apel->bidang_id)
                                        <x-kominfo::badge tone="perhatian">{{ __('Dari :bidang', ['bidang' => $petugas->pegawai->bidang->nama]) }}</x-kominfo::badge>
                                    @endif
                                    @unless ($petugas->pegawai->is_active)
                                        <x-kominfo::badge tone="gagal">{{ __('Nonaktif') }}</x-kominfo::badge>
                                    @endunless
                                @else
                                    <span class="text-rose-700 dark:text-rose-400">
                                        {{ $petugas->peran === PeranApel::Pembina ? __('Bidang belum punya kepala') : __('Belum ada staf') }}
                                    </span>
                                @endif
                            </div>
                        </div>
                        @can(KominfoPermissions::APEL_UPDATE)
                            <x-kominfo::link-button class="inline-flex size-10 shrink-0 items-center justify-center sm:size-8"
                                wire:click="bukaGanti('{{ $apel->tanggal }}', '{{ $petugas->peran->value }}')"
                                title="{{ __('Ganti') }}"
                                aria-label="{{ __('Ganti :peran', ['peran' => $petugas->peran->label()]) }}">
                                <x-lucide-pencil class="size-4 shrink-0" aria-hidden="true" />
                            </x-kominfo::link-button>
                        @endcan
                    </li>
                @endforeach
            </ul>

            @if ($aksi === 'ganti' && $tanggal === $apel->tanggal && $peran !== '')
                <form wire:submit="ganti" wire:key="ganti-{{ $apel->tanggal }}-{{ $peran }}" class="mt-2.5 grid gap-3 rounded-xl border border-gray-200 bg-gray-50 p-3 dark:border-gray-700 dark:bg-gray-900/40 md:grid-cols-[1fr_auto] md:items-end">
                    <div>
                        <x-core::select-dropdown :label="__('Pengganti :peran', ['peran' => PeranApel::tryFrom($peran)?->label()])" model="pegawai_id" :items="$this->pilihanPegawai($apel)"
                            labelField="label" valueField="id" :placeholder="__('Pilih pegawai')" />
                        <x-core::input-error for="pegawai_id" class="mt-1" />
                    </div>
                    <div class="flex flex-wrap justify-end gap-3">
                        <x-core::secondary-button type="button" wire:click="tutup" label="{{ __('Batal') }}" />
                        <x-core::button type="submit" wire:loading.attr="disabled" wire:target="ganti" label="{{ __('Simpan') }}" />
                    </div>
                </form>
            @endif

            @if ($aksi === 'tunda' && $tanggal === $apel->tanggal)
                <form wire:submit="tunda" wire:key="tunda-{{ $apel->tanggal }}" class="mt-2.5 grid gap-3 rounded-xl border border-gray-200 bg-gray-50 p-3 dark:border-gray-700 dark:bg-gray-900/40 md:grid-cols-2">
                    <div>
                        <x-core::select-dropdown :label="__('Bidang pengganti')" model="bidang_id" :items="$this->pilihanBidang($apel)"
                            labelField="label" valueField="id" :placeholder="__('Pilih bidang')" />
                        <x-core::input-error for="bidang_id" class="mt-1" />
                    </div>
                    <div>
                        <x-core::label for="alasan" :value="__('Alasan')" />
                        <x-core::input id="alasan" type="text" wire:model="alasan" maxlength="255" placeholder="{{ __('Contoh: dinas luar') }}" />
                        <x-core::input-error for="alasan" class="mt-1" />
                    </div>
                    <p class="text-xs text-gray-500 dark:text-gray-400 md:col-span-2">
                        {{ __('Bidang yang ditunda mendapat giliran pada Senin terdekat yang belum dikunci.') }}
                    </p>
                    <div class="flex flex-wrap justify-end gap-3 md:col-span-2">
                        <x-core::secondary-button type="button" wire:click="tutup" label="{{ __('Batal') }}" />
                        <x-core::button type="submit" wire:loading.attr="disabled" wire:target="tunda" label="{{ __('Tunda') }}" />
                    </div>
                </form>
            @endif
        </x-kominfo::card>
    @empty
        <x-core::page-container>
            <div class="flex flex-col items-center justify-center py-10 text-center">
                <span class="flex size-12 items-center justify-center rounded-full bg-gray-100 text-gray-500 dark:bg-gray-800 dark:text-gray-400">
                    <x-lucide-flag class="size-6" />
                </span>
                <p class="mt-3 text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('Belum ada jadwal apel.') }}</p>
                <p class="mt-1 max-w-sm text-xs text-gray-500 dark:text-gray-400">
                    {{ __('Isi bidang dan pegawai lebih dulu. Jadwal empat Senin ke depan tersusun otomatis.') }}
                </p>
            </div>
        </x-core::page-container>
    @endforelse
</div>
