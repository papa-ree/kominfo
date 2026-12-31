<?php

use App\Models\User;
use Bale\Kominfo\Enums\JenisPesan;
use Bale\Kominfo\KominfoPermissions;
use Bale\Kominfo\Livewire\Pages\Landlord\Pesan\Index;
use Bale\Kominfo\Models\Apel;
use Bale\Kominfo\Models\Grup;
use Bale\Kominfo\Models\Jadwal;
use Bale\Kominfo\Notifications\PesanKominfo;
use Bale\Kominfo\Services\PengabarApel;
use Bale\Kominfo\Services\PenyusunApel;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Paparee\Rakaca\Models\Setting;

require_once __DIR__.'/../helpers.php';

beforeEach(function () {
    $this->artisan('kominfo:install')->assertSuccessful();
    $user = User::factory()->create();
    $user->givePermissionTo(['dashboard', KominfoPermissions::PENGINGAT_READ, KominfoPermissions::PENGINGAT_UPDATE]);
    $this->actingAs($user);
});

it('memakai teks bawaan sampai diubah, lalu bisa kembali ke bawaan', function () {
    $jadwal = Jadwal::where('mulai', '07:00')->first();
    expect($jadwal->pesan())->toBe("*Pengingat presensi masuk*\nPresensi dibuka pukul 07.00 sampai 07.30. Jangan lupa presensi sebelum pukul 07.30.");

    $halaman = Livewire::test(Index::class)
        ->set('isi.masuk', "Ayo presensi!\r\nTutup {selesai}.")
        ->assertSee('Tutup 07.30.')
        ->call('simpan')->assertHasNoErrors();
    expect($jadwal->pesan())->toBe("Ayo presensi!\nTutup 07.30.");

    $halaman->call('bawaan', 'masuk')->call('simpan')->assertHasNoErrors();
    expect($jadwal->pesan())->toContain('*Pengingat presensi masuk*')
        ->and(Setting::where('key', 'like', 'kominfo.pesan.%')->whereNotNull('value')->exists())->toBeFalse();
});

it('menolak pesan kosong, terlalu panjang, dan isian yang tidak dikenal', function (string $teks) {
    Livewire::test(Index::class)->set('isi.masuk', $teks)->call('simpan')->assertHasErrors('isi.masuk');

    expect(JenisPesan::Masuk->isi())->toBe(JenisPesan::Masuk->bawaan());
})->with(['  ', str_repeat('a', 1001), 'Halo {nama}', 'Tutup {selesei}']);

it('teks bawaan hanya memakai isian yang tersedia', function (JenisPesan $jenis) {
    expect($jenis->susun($jenis->contoh()))->not->toMatch('/[{}]/');
})->with(JenisPesan::cases());

it('memakai teks yang diatur untuk kabar apel ke grup dan petugas', function () {
    Notification::fake();
    kominfoNyala();
    Grup::create(['label' => 'Semua', 'jid' => '120363000000000001@g.us']);
    $this->travelTo('2027-01-07 14:00');
    $a = kominfoBidang('Aptika', 1, 5);
    // Nama yang mirip isian tidak boleh ikut diganti.
    $a->pegawais()->where('is_kepala', true)->first()->update(['nama' => 'Kepala {peran}', 'nomor' => '081200000001']);
    app(PenyusunApel::class)->susun();
    JenisPesan::ApelGrup->simpan("Apel {bidang} {tanggal}\n{petugas}");
    JenisPesan::ApelPribadi->simpan('{nama} jadi {peran}');

    app(PengabarApel::class)->kabariTerjadwal();

    $pesan = [];
    Notification::assertSentOnDemand(PesanKominfo::class, function ($n) use (&$pesan) {
        return (bool) $pesan[] = $n->pesan;
    });
    expect(Apel::where('tanggal', '2027-01-11')->exists())->toBeTrue()
        ->and($pesan)->toHaveCount(2)
        ->and($pesan[0])->toStartWith("Apel Aptika Senin, 11 Januari 2027\nPembina apel: Kepala {peran}\nPemimpin upacara: Aptika 0")
        ->and($pesan[1])->toBe('Kepala {peran} jadi Pembina apel');
});
