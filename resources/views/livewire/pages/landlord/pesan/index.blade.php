@use('Bale\Kominfo\KominfoPermissions')

@php($bolehUbah = auth()->user()?->can(KominfoPermissions::PENGINGAT_UPDATE))

<div class="space-y-4">
    <x-core::page-header :title="__('Pesan WhatsApp')"
        :subtitle="__('Isian dalam kurung kurawal diganti otomatis saat dikirim. Teks di antara tanda * tampil tebal di WhatsApp.')" />

    <form wire:submit="simpan" class="space-y-4">
        @foreach ($daftar as $jenis)
            <x-kominfo::card wire:key="pesan-{{ $jenis->value }}" :title="$jenis->label()" :subtitle="$jenis->keterangan()" icon="message-square">
                @if ($bolehUbah)
                    <x-slot name="action">
                        <x-kominfo::link-button wire:click="bawaan('{{ $jenis->value }}')" aria-label="{{ __('Pakai teks bawaan untuk :pesan', ['pesan' => $jenis->label()]) }}">{{ __('Pakai teks bawaan') }}</x-kominfo::link-button>
                    </x-slot>
                @endif

                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <x-core::label for="isi-{{ $jenis->value }}" :value="__('Isi pesan')" />
                        <x-core::textarea id="isi-{{ $jenis->value }}" rows="6" maxlength="1000"
                            wire:model.live.debounce.500ms="isi.{{ $jenis->value }}" :disabled="! $bolehUbah" />
                        <x-core::input-error for="isi.{{ $jenis->value }}" class="mt-1" />
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                            {{ __('Isian:') }}
                            <span class="font-mono">{{ '{'.implode('} {', array_keys($jenis->contoh())).'}' }}</span>
                        </p>
                    </div>
                    <div>
                        <p class="mb-2 text-sm font-medium text-gray-900 dark:text-white">{{ __('Contoh hasil') }}</p>
                        <div class="whitespace-pre-line break-words rounded-xl border border-gray-200 bg-gray-50 p-4 text-sm text-gray-700 dark:border-gray-700 dark:bg-gray-900/40 dark:text-gray-300">{{ $jenis->susun($jenis->contoh(), (string) ($isi[$jenis->value] ?? '')) }}</div>
                    </div>
                </div>
            </x-kominfo::card>
        @endforeach

        @if ($bolehUbah)
            <div class="flex justify-end">
                <x-core::button type="submit" wire:loading.attr="disabled" wire:target="simpan" label="{{ __('Simpan Pesan') }}" />
            </div>
        @endif
    </form>
</div>
