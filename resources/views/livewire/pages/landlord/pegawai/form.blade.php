<div class="mx-auto max-w-3xl space-y-4">
    <x-core::breadcrumb
        :items="[['label' => __('Pegawai'), 'route' => 'kominfo.pegawai.index']]"
        :active="$pegawaiId ? __('Ubah') : __('Tambah')" />

    <x-core::page-header :title="$pegawaiId ? __('Ubah Pegawai') : __('Tambah Pegawai')" />

    <x-kominfo::card :title="__('Cari dari Nawasara')" :subtitle="__('Nama dan NIP terisi otomatis. Bidang dan nomor WhatsApp tetap diisi sendiri.')" icon="search">
        <form wire:submit="cariAsn" class="flex flex-col gap-3 sm:flex-row sm:items-end">
            <div class="min-w-0 flex-1">
                <x-core::label for="cari" :value="__('Nama atau NIP')" />
                <x-core::input id="cari" type="search" wire:model="cari" maxlength="100" autocomplete="off" />
            </div>
            <x-core::button type="submit" wire:loading.attr="disabled" wire:target="cariAsn, halaman" label="{{ __('Cari') }}" />
        </form>
        <x-core::input-error for="cari" class="mt-2" />
        <p wire:loading wire:target="cariAsn, halaman" role="status" class="mt-3 text-sm text-gray-500 dark:text-gray-400">{{ __('Mencari...') }}</p>

        @if ($hasil)
            <div wire:loading.remove wire:target="cariAsn, halaman" class="mt-4">
                <ul class="max-h-80 divide-y divide-gray-100 overflow-y-auto dark:divide-gray-700">
                    @forelse ($hasil['data'] as $i => $orang)
                        <li wire:key="asn-{{ $hasil['halaman'] }}-{{ $i }}" class="flex items-center justify-between gap-3 py-2.5">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2 text-sm font-medium text-gray-900 dark:text-white">
                                    {{ $orang['nama'] }}
                                    @unless ($orang['aktif'])
                                        <x-kominfo::badge>{{ __('Akun nonaktif') }}</x-kominfo::badge>
                                    @endunless
                                </div>
                                <p class="mt-0.5 text-xs tabular-nums text-gray-500 dark:text-gray-400">{{ $orang['nip'] ?? __('Tanpa NIP') }}</p>
                            </div>
                            @if (in_array($orang['nip'], $nipTerdaftar, true))
                                <x-kominfo::badge tone="aktif">{{ __('Sudah terdaftar') }}</x-kominfo::badge>
                            @else
                                <x-kominfo::link-button wire:click="pilih({{ $i }})" aria-label="{{ __('Pilih :nama', ['nama' => $orang['nama']]) }}">{{ __('Pilih') }}</x-kominfo::link-button>
                            @endif
                        </li>
                    @empty
                        <li class="py-6 text-center text-sm text-gray-500 dark:text-gray-400">{{ __('Tidak ada yang cocok. Pegawai bisa diisi manual di bawah.') }}</li>
                    @endforelse
                </ul>
                @if ($hasil['akhir'] > 1)
                    <div class="mt-3 flex items-center justify-between gap-3 border-t border-gray-200 pt-3 dark:border-gray-700">
                        <x-kominfo::link-button wire:click="halaman({{ $hasil['halaman'] - 1 }})" :disabled="$hasil['halaman'] <= 1">{{ __('Sebelumnya') }}</x-kominfo::link-button>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            {{ __('Halaman :halaman dari :akhir, :total orang', ['halaman' => $hasil['halaman'], 'akhir' => $hasil['akhir'], 'total' => $hasil['total']]) }}
                        </p>
                        <x-kominfo::link-button wire:click="halaman({{ $hasil['halaman'] + 1 }})" :disabled="$hasil['halaman'] >= $hasil['akhir']">{{ __('Berikutnya') }}</x-kominfo::link-button>
                    </div>
                @endif
            </div>
        @endif
    </x-kominfo::card>

    <form wire:submit="simpan" class="space-y-4">
        <x-core::page-container>
            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <x-core::label for="nama" :value="__('Nama')" />
                    <x-core::input id="nama" type="text" wire:model="nama" maxlength="255" autocomplete="off" />
                    <x-core::input-error for="nama" class="mt-1" />
                </div>
                <div>
                    <x-core::label for="nip" :value="__('NIP (boleh kosong)')" />
                    <x-core::input id="nip" type="text" wire:model="nip" maxlength="30" autocomplete="off" />
                    <x-core::input-error for="nip" class="mt-1" />
                </div>
                <div>
                    <x-core::select-dropdown :label="__('Bidang')" model="bidang_id"
                        :items="$bidangs->map(fn ($b) => ['id' => $b->id, 'label' => $b->nama])->all()"
                        labelField="label" valueField="id" :placeholder="__('Pilih bidang')" />
                    <x-core::input-error for="bidang_id" class="mt-1" />
                </div>
                <div>
                    <x-core::label for="nomor" :value="__('Nomor WhatsApp')" />
                    <x-core::input id="nomor" type="tel" wire:model="nomor" maxlength="30" autocomplete="off" placeholder="081234567890" />
                    <x-core::input-error for="nomor" class="mt-1" />
                </div>
            </div>
        </x-core::page-container>

        <x-kominfo::card :title="__('Tugas apel')" :subtitle="__('Petugas hanya dipilih untuk peran yang dicentang.')" icon="flag">
            <label class="flex cursor-pointer items-start gap-2.5">
                <x-core::checkbox wire:model.live="is_kepala" />
                <span class="text-sm text-gray-700 dark:text-gray-300">
                    {{ __('Kepala bidang') }}
                    <span class="block text-xs text-gray-500 dark:text-gray-400">{{ __('Menjadi pembina saat bidangnya bertugas dan tidak ikut rotasi petugas.') }}</span>
                </span>
            </label>
            <x-core::input-error for="is_kepala" class="mt-1" />

            @unless ($is_kepala)
                <fieldset class="mt-4 border-t border-gray-200 pt-4 dark:border-gray-700">
                    <legend class="sr-only">{{ __('Peran yang boleh dipegang') }}</legend>
                    <div class="grid gap-3 sm:grid-cols-2">
                        @foreach ($daftarPeran as $p)
                            <label wire:key="peran-{{ $p->value }}" class="flex cursor-pointer items-center gap-2.5">
                                <x-core::checkbox value="{{ $p->value }}" wire:model="peran" />
                                <span class="text-sm text-gray-700 dark:text-gray-300">{{ $p->label() }}</span>
                            </label>
                        @endforeach
                    </div>
                    <x-core::input-error for="peran.*" class="mt-1" />
                </fieldset>
            @endunless
        </x-kominfo::card>

        <x-core::page-container>
            <div class="space-y-3">
                <label class="flex cursor-pointer items-start gap-2.5">
                    <x-core::checkbox wire:model="ikut_pengingat" />
                    <span class="text-sm text-gray-700 dark:text-gray-300">
                        {{ __('Kirim pengingat presensi dan aktivitas ke nomor pribadi') }}
                        <span class="block text-xs text-gray-500 dark:text-gray-400">{{ __('Kabar tugas apel tetap dikirim walau ini tidak dicentang.') }}</span>
                    </span>
                </label>
                <label class="flex cursor-pointer items-center gap-2.5">
                    <x-core::checkbox wire:model="is_active" />
                    <span class="text-sm text-gray-700 dark:text-gray-300">{{ __('Aktif') }}</span>
                </label>
            </div>
        </x-core::page-container>

        <div class="flex flex-wrap items-center justify-end gap-3">
            <x-core::secondary-button link href="{{ route('kominfo.pegawai.index') }}" label="{{ __('Batal') }}" />
            <x-core::button type="submit" wire:loading.attr="disabled" wire:target="simpan" label="{{ __('Simpan') }}" />
        </div>
    </form>
</div>
