@use('Bale\Kominfo\KominfoPermissions')
@use('Bale\Kominfo\Models\Libur')
@use('Carbon\Carbon')

@php($bolehUbah = auth()->user()?->can(KominfoPermissions::PENGINGAT_UPDATE))

<div class="space-y-4">
    <x-core::page-header :title="__('Pengingat Presensi')"
        :subtitle="__('Dikirim ke grup aktif dan :jumlah nomor pribadi. Hari libur dan akhir pekan dilewati.', ['jumlah' => $jumlahPribadi])" />

    @if (! $menyala || ! $adaRute || ! $adaDataTahunIni)
        <div role="status" class="space-y-1 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800 dark:border-amber-800/40 dark:bg-amber-900/20 dark:text-amber-300">
            @unless ($menyala)
                <p>{{ __('Pengiriman masih mati. Isi KOMINFO_WA_NOTIFY=true di server untuk menyalakannya.') }}</p>
            @endunless
            @unless ($adaRute)
                <p>{{ __('Rute Wara belum ada, jadi pesan tidak bisa dikirim. Di Wara > Client, buka :client lalu tambah rute dengan purpose :purpose.', ['client' => config('kominfo.notify.client_name'), 'purpose' => config('kominfo.notify.purpose')]) }}</p>
            @endunless
            @unless ($adaDataTahunIni)
                <p>{{ __('Data libur nasional tahun ini belum ada. Pengingat bisa terkirim di tanggal merah.') }}</p>
            @endunless
        </div>
    @endif

    <x-kominfo::card :title="__('Jam pengingat')" :subtitle="__('Presensi: saat dibuka dan 10 menit sebelum ditutup. Aktivitas: dua kali pada menit acak.')" icon="alarm-clock">
        <form wire:submit="simpanJam" class="space-y-5">
            @foreach ($jadwals as $kelompok)
                <fieldset wire:key="jadwal-{{ implode('-', $kelompok->first()->hari) }}">
                    <legend class="mb-2 text-sm font-semibold text-gray-900 dark:text-white">
                        {{ $kelompok->first()->hari === [5] ? __('Jumat') : __('Senin sampai Kamis') }}
                    </legend>
                    <div class="divide-y divide-gray-100 dark:divide-gray-700">
                        @foreach ($kelompok as $jadwal)
                            <div wire:key="jadwal-{{ $jadwal->id }}" class="grid grid-cols-2 items-center gap-3 py-2.5 md:grid-cols-[minmax(0,1fr)_9rem_9rem]">
                                <label class="col-span-2 flex cursor-pointer items-center gap-2.5 md:col-span-1">
                                    <x-core::checkbox wire:model="jam.{{ $jadwal->id }}.is_active" :disabled="! $bolehUbah" />
                                    <span class="text-sm text-gray-700 dark:text-gray-300">{{ $jadwal->jenis->label() }}</span>
                                </label>
                                <x-core::input type="time" wire:model="jam.{{ $jadwal->id }}.mulai" :disabled="! $bolehUbah"
                                    aria-label="{{ __(':jenis, jam mulai', ['jenis' => $jadwal->jenis->label()]) }}" />
                                <x-core::input type="time" wire:model="jam.{{ $jadwal->id }}.selesai" :disabled="! $bolehUbah"
                                    aria-label="{{ __(':jenis, jam selesai', ['jenis' => $jadwal->jenis->label()]) }}" />
                                <x-core::input-error for="jam.{{ $jadwal->id }}.mulai" class="col-span-full" />
                                <x-core::input-error for="jam.{{ $jadwal->id }}.selesai" class="col-span-full" />
                            </div>
                        @endforeach
                    </div>
                </fieldset>
            @endforeach

            @if ($bolehUbah)
                <div class="flex justify-end">
                    <x-core::button type="submit" wire:loading.attr="disabled" wire:target="simpanJam" label="{{ __('Simpan Jam') }}" />
                </div>
            @endif
        </form>
    </x-kominfo::card>

    <x-kominfo::card :title="__('Grup WhatsApp')" :subtitle="__('Nomor pengirim harus sudah menjadi anggota grup.')" icon="message-square">
        @if ($bolehUbah)
            <form wire:submit="tambahGrup" class="mb-4 grid gap-4 md:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_auto] md:items-end">
                <div>
                    <x-core::label for="label" :value="__('Nama grup')" />
                    <x-core::input id="label" type="text" wire:model="label" maxlength="255" autocomplete="off" />
                    <x-core::input-error for="label" class="mt-1" />
                </div>
                <div>
                    <x-core::label for="jid" :value="__('JID grup')" />
                    <x-core::input id="jid" type="text" wire:model="jid" maxlength="255" autocomplete="off" placeholder="120363...@g.us" />
                    <x-core::input-error for="jid" class="mt-1" />
                </div>
                <x-core::button type="submit" wire:loading.attr="disabled" wire:target="tambahGrup" label="{{ __('Tambah') }}" />
            </form>
        @endif

        <ul class="divide-y divide-gray-100 dark:divide-gray-700">
            @forelse ($grups as $grup)
                <li wire:key="grup-{{ $grup->id }}" class="flex flex-col gap-2 py-3 sm:flex-row sm:items-center sm:justify-between">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2 text-sm font-medium text-gray-900 dark:text-white">
                            {{ $grup->label }}
                            <x-kominfo::badge :tone="$grup->is_active ? 'aktif' : 'netral'">{{ $grup->is_active ? __('Aktif') : __('Nonaktif') }}</x-kominfo::badge>
                        </div>
                        <p class="mt-0.5 truncate font-mono text-xs text-gray-500 dark:text-gray-400">{{ $grup->jid }}</p>
                    </div>
                    @if ($bolehUbah)
                        <div class="flex items-center gap-1">
                            <x-kominfo::link-button wire:click="ujiGrup('{{ $grup->id }}')" wire:confirm="{{ __('Kirim pesan uji coba ke grup ini?') }}">{{ __('Uji kirim') }}</x-kominfo::link-button>
                            <x-kominfo::link-button wire:click="alihGrup('{{ $grup->id }}')">{{ $grup->is_active ? __('Nonaktifkan') : __('Aktifkan') }}</x-kominfo::link-button>
                            <x-kominfo::link-button danger wire:click="hapusGrup('{{ $grup->id }}')" wire:confirm="{{ __('Hapus grup ini?') }}">{{ __('Hapus') }}</x-kominfo::link-button>
                        </div>
                    @endif
                </li>
            @empty
                <li class="py-8 text-center text-sm text-gray-500 dark:text-gray-400">{{ __('Belum ada grup.') }}</li>
            @endforelse
        </ul>
    </x-kominfo::card>

    <x-kominfo::card :title="__('Hari libur mendatang')"
        :subtitle="$disinkron ? __('Terakhir diambil :waktu.', ['waktu' => Carbon::parse($disinkron)->locale('id')->translatedFormat('j F Y H.i')]) : __('Belum pernah diambil.')"
        icon="calendar-off">
        @if ($bolehUbah)
            <x-slot name="action">
                <x-kominfo::link-button wire:click="sinkronLibur" wire:loading.attr="disabled" wire:target="sinkronLibur">{{ __('Ambil data terbaru') }}</x-kominfo::link-button>
            </x-slot>

            <form wire:submit="tambahLibur" class="mb-4 grid gap-4 md:grid-cols-[12rem_minmax(0,1fr)_auto] md:items-end">
                <div>
                    <x-core::date-picker :label="__('Tanggal')" model="tanggal" mode="date" />
                    <x-core::input-error for="tanggal" class="mt-1" />
                </div>
                <div>
                    <x-core::label for="keterangan" :value="__('Keterangan')" />
                    <x-core::input id="keterangan" type="text" wire:model="keterangan" maxlength="255" autocomplete="off" placeholder="{{ __('Contoh: libur daerah') }}" />
                    <x-core::input-error for="keterangan" class="mt-1" />
                </div>
                <x-core::button type="submit" wire:loading.attr="disabled" wire:target="tambahLibur" label="{{ __('Tambah') }}" />
            </form>
        @endif

        <ul class="max-h-96 divide-y divide-gray-100 overflow-y-auto dark:divide-gray-700">
            @forelse ($liburs as $libur)
                <li wire:key="libur-{{ $libur->id }}" class="flex flex-col gap-2 py-3 sm:flex-row sm:items-center sm:justify-between">
                    <div class="min-w-0">
                        <p class="text-sm font-medium text-gray-900 dark:text-white">{{ Carbon::parse($libur->tanggal)->locale('id')->translatedFormat('l, j F Y') }}</p>
                        <div class="mt-0.5 flex flex-wrap items-center gap-2 text-xs text-gray-500 dark:text-gray-400">
                            {{ $libur->keterangan }}
                            @if ($libur->sumber === Libur::SUMBER_MANUAL)
                                <x-kominfo::badge>{{ __('Ditambah admin') }}</x-kominfo::badge>
                            @endif
                            @unless ($libur->is_libur)
                                <x-kominfo::badge tone="perhatian">{{ __('Tetap masuk') }}</x-kominfo::badge>
                            @endunless
                        </div>
                    </div>
                    @if ($bolehUbah)
                        <div class="flex items-center gap-1">
                            <x-kominfo::link-button wire:click="alihLibur('{{ $libur->id }}')">{{ $libur->is_libur ? __('Tetap masuk') : __('Jadikan libur') }}</x-kominfo::link-button>
                            @if ($libur->sumber === Libur::SUMBER_MANUAL)
                                <x-kominfo::link-button danger wire:click="hapusLibur('{{ $libur->id }}')" wire:confirm="{{ __('Hapus hari libur ini?') }}">{{ __('Hapus') }}</x-kominfo::link-button>
                            @endif
                        </div>
                    @endif
                </li>
            @empty
                <li class="py-8 text-center text-sm text-gray-500 dark:text-gray-400">{{ __('Belum ada data libur.') }}</li>
            @endforelse
        </ul>
    </x-kominfo::card>
</div>
