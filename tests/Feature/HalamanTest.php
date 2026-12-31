<?php

use App\Models\User;
use Bale\Kominfo\KominfoPermissions;
use Bale\Kominfo\Livewire\Pages\Landlord\Apel\Index as HalamanApel;
use Bale\Kominfo\Livewire\Pages\Landlord\Bidang\Index as HalamanBidang;
use Bale\Kominfo\Livewire\Pages\Landlord\Pegawai\Form;
use Bale\Kominfo\Livewire\Pages\Landlord\Pegawai\Index as HalamanPegawai;
use Bale\Kominfo\Livewire\Pages\Landlord\Pengingat\Index as HalamanPengingat;
use Bale\Kominfo\Livewire\Pages\Landlord\Pesan\Index as HalamanPesan;
use Bale\Kominfo\Models\Apel;
use Bale\Kominfo\Models\Bidang;
use Bale\Kominfo\Models\Grup;
use Bale\Kominfo\Models\Jadwal;
use Bale\Kominfo\Models\Libur;
use Bale\Kominfo\Models\Pegawai;
use Bale\Kominfo\Services\PenyusunApel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

require_once __DIR__.'/../helpers.php';

beforeEach(function () {
    $this->travelTo('2027-01-02 08:00');
    Notification::fake();
    $this->artisan('kominfo:install')->assertSuccessful();
    $this->masuk = function (string ...$izin): void {
        $user = User::factory()->create();
        $user->givePermissionTo(['dashboard', ...$izin]);
        $this->actingAs($user);
    };
    $this->bidang = kominfoBidang('Aptika', 1, 6);
    kominfoBidang('Statistik', 2, 5);
    app(PenyusunApel::class)->susun();
});

it('menolak tamu dan pengguna tanpa izin di semua halaman', function () {
    $pegawai = Pegawai::first();
    $url = ['kominfo/apel', 'kominfo/pengingat', 'kominfo/pesan', 'kominfo/bidang', 'kominfo/pegawai', 'kominfo/pegawai/create', "kominfo/pegawai/{$pegawai->id}/edit"];

    foreach ($url as $u) {
        $this->get($u)->assertRedirect();
    }

    ($this->masuk)();
    foreach ($url as $u) {
        $this->get($u)->assertForbidden();
    }
});

it('menolak semua aksi dari pemegang izin baca', function (string $halaman, string $aksi, array $isi = []) {
    ($this->masuk)(KominfoPermissions::APEL_READ, KominfoPermissions::PENGINGAT_READ, KominfoPermissions::PEGAWAI_READ);

    Livewire::test($halaman)->call($aksi, ...$isi)->assertForbidden();
})->with([
    [HalamanApel::class, 'susun'],
    [HalamanApel::class, 'kirim', ['2027-01-04']],
    [HalamanApel::class, 'bukaGanti', ['2027-01-04', 'mc']],
    [HalamanApel::class, 'bukaTunda', ['2027-01-04']],
    [HalamanApel::class, 'ganti'],
    [HalamanApel::class, 'tunda'],
    [HalamanBidang::class, 'ubah', ['x']],
    [HalamanBidang::class, 'simpan'],
    [HalamanBidang::class, 'hapus', ['x']],
    [HalamanPegawai::class, 'hapus', ['x']],
    [HalamanPengingat::class, 'simpanJam'],
    [HalamanPengingat::class, 'tambahGrup'],
    [HalamanPengingat::class, 'alihGrup', ['x']],
    [HalamanPengingat::class, 'hapusGrup', ['x']],
    [HalamanPengingat::class, 'ujiGrup', ['x']],
    [HalamanPengingat::class, 'tambahLibur'],
    [HalamanPengingat::class, 'alihLibur', ['x']],
    [HalamanPengingat::class, 'hapusLibur', ['x']],
    [HalamanPengingat::class, 'sinkronLibur'],
    [HalamanPesan::class, 'simpan'],
    [HalamanPesan::class, 'bawaan', ['masuk']],
]);

it('mengganti petugas dan menunda bidang dari halaman', function () {
    ($this->masuk)(KominfoPermissions::APEL_READ, KominfoPermissions::APEL_UPDATE);
    $pengganti = Pegawai::where('nama', 'Aptika 06')->first();
    $statistik = Bidang::where('nama', 'Statistik')->first();

    Livewire::test(HalamanApel::class)
        ->call('bukaGanti', '2027-01-04', 'mc')
        ->set('pegawai_id', Pegawai::where('is_kepala', true)->first()->id)
        ->call('ganti')->assertHasErrors('pegawai_id')
        ->set('pegawai_id', $pengganti->id)
        ->call('ganti')->assertHasNoErrors()->assertSet('aksi', '')
        ->assertSee('Aptika 06')
        ->call('bukaTunda', '2027-01-04')
        ->assertSet('bidang_id', $statistik->id)
        ->call('tunda')->assertHasErrors('alasan')
        ->set('alasan', 'Dinas luar')
        ->call('tunda')->assertHasNoErrors()
        ->assertSee('Menggantikan Aptika');

    expect(Apel::where('tanggal', '2027-01-04')->first()->bidang_id)->toBe($statistik->id);
});

it('menyimpan pegawai, menormalkan nomor, dan tidak mencatat nomor di log', function () {
    ($this->masuk)(KominfoPermissions::PEGAWAI_READ, KominfoPermissions::PEGAWAI_CREATE, KominfoPermissions::PEGAWAI_UPDATE);

    Livewire::test(Form::class)
        ->set(['nama' => 'Baru', 'bidang_id' => $this->bidang->id, 'ikut_pengingat' => true])
        ->call('simpan')->assertHasErrors('nomor')
        ->set('nomor', '123')->call('simpan')->assertHasErrors('nomor')
        ->set('nomor', '0812-3456-7890')->set('peran', ['pembina'])->call('simpan')->assertHasErrors('peran.0')
        ->set('peran', ['ajudan'])->call('simpan')->assertHasNoErrors()->assertRedirect(route('kominfo.pegawai.index'));

    $pegawai = Pegawai::where('nama', 'Baru')->first();
    expect($pegawai->nomor)->toBe('6281234567890')
        ->and($pegawai->peran)->toBe(['ajudan'])
        ->and(DB::table('kominfo_pegawais')->where('id', $pegawai->id)->value('nomor'))->not->toContain('6281234567890')
        ->and(Activity::where('subject_id', $pegawai->id)->get()->toJson())->not->toContain('6281234567890');

    $this->get('kominfo/pegawai')->assertOk()->assertSee('7890')->assertDontSee('6281234567890');
});

it('membatasi satu kepala aktif per bidang dan mengosongkan perannya', function () {
    ($this->masuk)(KominfoPermissions::PEGAWAI_CREATE, KominfoPermissions::PEGAWAI_UPDATE);
    $orang = Pegawai::where('nama', 'Aptika 01')->first();

    $form = Livewire::test(Form::class, ['pegawai' => $orang->id])->set('is_kepala', true)
        ->call('simpan')->assertHasErrors('is_kepala');

    Pegawai::where('nama', 'Kepala Aptika')->update(['is_active' => false]);
    $form->call('simpan')->assertHasNoErrors();

    expect($orang->fresh()->peran)->toBe([])->and($orang->fresh()->is_kepala)->toBeTrue();
});

it('menolak menghapus bidang yang masih dipakai', function () {
    ($this->masuk)(...KominfoPermissions::ALL);

    Livewire::test(HalamanBidang::class)
        ->call('hapus', $this->bidang->id)
        ->set('nama', 'Aptika')->call('simpan')->assertHasErrors('nama')
        ->set('nama', 'Kosong')->call('simpan')->assertHasNoErrors();

    expect(Bidang::whereKey($this->bidang->id)->exists())->toBeTrue()->and(Bidang::where('nama', 'Kosong')->exists())->toBeTrue();
});

it('mengatur jam, grup, dan libur', function () {
    ($this->masuk)(KominfoPermissions::PENGINGAT_READ, KominfoPermissions::PENGINGAT_UPDATE);
    $jadwal = Jadwal::where('mulai', '07:00')->first();

    Livewire::test(HalamanPengingat::class)
        ->set("jam.{$jadwal->id}.selesai", '07:10')->call('simpanJam')->assertHasErrors("jam.{$jadwal->id}.selesai")
        ->set("jam.{$jadwal->id}.selesai", '07:45')->call('simpanJam')->assertHasNoErrors()
        ->set(['label' => 'Semua', 'jid' => '081234567890'])->call('tambahGrup')->assertHasErrors('jid')
        ->set('jid', '120363000000000001@g.us')->call('tambahGrup')->assertHasNoErrors()
        ->set(['tanggal' => '2027-01-04', 'keterangan' => 'Libur daerah'])->call('tambahLibur')->assertHasNoErrors()
        ->assertSee('Libur daerah');

    expect($jadwal->fresh()->selesai)->toBe('07:45')
        ->and(Libur::sole()->sumber)->toBe('manual')
        ->and(Apel::where('tanggal', '2027-01-04')->exists())->toBeFalse();

    Livewire::test(HalamanPengingat::class)->assertSee('Rute Wara belum ada')->call('ujiGrup', Grup::sole()->id);
    Notification::assertNothingSent();

    kominfoNyala();
    Livewire::test(HalamanPengingat::class)->assertDontSee('Rute Wara belum ada')->call('ujiGrup', Grup::sole()->id);
    expect(kominfoTujuan())->toBe(['120363000000000001@g.us']);
});

it('memasang izin dan role Admin Kominfo yang bisa membuka semua halaman', function () {
    $user = User::factory()->create();
    $user->assignRole('Admin Kominfo');
    $this->actingAs($user);

    foreach (['apel', 'pengingat', 'pesan', 'bidang', 'pegawai', 'pegawai/create'] as $u) {
        $this->get("kominfo/{$u}")->assertOk();
    }
});
