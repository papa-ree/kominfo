<?php

use Bale\Kominfo\KominfoPermissions;
use Bale\Kominfo\Livewire\Pages\Landlord\Apel;
use Bale\Kominfo\Livewire\Pages\Landlord\Bidang;
use Bale\Kominfo\Livewire\Pages\Landlord\Pegawai;
use Bale\Kominfo\Livewire\Pages\Landlord\Pengingat;
use Bale\Kominfo\Livewire\Pages\Landlord\Pesan;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->prefix('kominfo')->name('kominfo.')->group(function (): void {
    Route::get('/apel', Apel\Index::class)
        ->name('apel.index')
        ->middleware('can:'.KominfoPermissions::APEL_READ);

    Route::get('/pengingat', Pengingat\Index::class)
        ->name('pengingat.index')
        ->middleware('can:'.KominfoPermissions::PENGINGAT_READ);

    Route::get('/pesan', Pesan\Index::class)
        ->name('pesan.index')
        ->middleware('can:'.KominfoPermissions::PENGINGAT_READ);

    Route::get('/bidang', Bidang\Index::class)
        ->name('bidang.index')
        ->middleware('can:'.KominfoPermissions::PEGAWAI_READ);

    Route::get('/pegawai', Pegawai\Index::class)
        ->name('pegawai.index')
        ->middleware('can:'.KominfoPermissions::PEGAWAI_READ);

    Route::get('/pegawai/create', Pegawai\Form::class)
        ->name('pegawai.create')
        ->middleware('can:'.KominfoPermissions::PEGAWAI_CREATE);

    Route::get('/pegawai/{pegawai}/edit', Pegawai\Form::class)
        ->name('pegawai.edit')
        ->middleware('can:'.KominfoPermissions::PEGAWAI_UPDATE);
});
