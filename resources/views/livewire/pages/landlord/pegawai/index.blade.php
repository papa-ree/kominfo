@use('Bale\Kominfo\KominfoPermissions')

<div class="space-y-4">
    <x-core::page-header :title="__('Pegawai')" :subtitle="__('Peran apel dan penerima pengingat pribadi diatur per pegawai.')">
        <x-slot name="action">
            @can(KominfoPermissions::PEGAWAI_CREATE)
                <x-core::button link href="{{ route('kominfo.pegawai.create') }}" label="{{ __('Tambah Pegawai') }}">
                    <x-slot name="icon"><x-lucide-plus class="size-4" /></x-slot>
                </x-core::button>
            @endcan
        </x-slot>
    </x-core::page-header>

    <livewire:core-shared-components::data-table
        model="Bale\Kominfo\Models\Pegawai"
        rowView="kominfo::livewire.pages.landlord.pegawai.section.pegawai-row"
        :with="['bidang']"
        :withCount="['tugas']"
        :columns="[
            ['key' => 'nama', 'label' => __('Nama'), 'sortable' => true],
            ['key' => 'peran', 'label' => __('Peran apel'), 'hidden' => 'lg', 'sortable' => false],
            ['key' => 'ikut_pengingat', 'label' => __('Pengingat'), 'hidden' => 'md', 'sortable' => true],
            ['key' => 'tugas_count', 'label' => __('Jumlah tugas'), 'hidden' => 'sm', 'sortable' => true],
        ]"
        :searchable="['nama', 'nip']"
        :searchPlaceholder="__('Cari nama atau NIP')"
        sortField="nama"
        sortDirection="asc"
        :perPage="25" />
</div>
