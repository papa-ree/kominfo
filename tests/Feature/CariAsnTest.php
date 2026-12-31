<?php

use App\Models\User;
use Bale\Kominfo\KominfoPermissions;
use Bale\Kominfo\Livewire\Pages\Landlord\Pegawai\Form;
use Bale\Kominfo\Models\Pegawai;
use Bale\Nawasara\Models\NawasaraConnection;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

require_once __DIR__.'/../helpers.php';

beforeEach(function () {
    $this->artisan('kominfo:install')->assertSuccessful();
    $user = User::factory()->create();
    $user->givePermissionTo(['dashboard', KominfoPermissions::PEGAWAI_CREATE]);
    $this->actingAs($user);
    $this->bidang = kominfoBidang('Aptika', 1, 0, kepala: false);

    $this->endpoint = NawasaraConnection::create(['name' => 'Uji', 'base_url' => 'https://nawasara.test/', 'token' => 'rahasia'])
        ->endpoints()->create(['name' => 'ASN', 'path' => '/api/v1/keycloak/users', 'method' => 'GET', 'payload' => [], 'available_path' => 'x', 'reason_path' => 'x']);

    $this->balas = fn () => Http::fake(fn (Request $r) => Http::response([
        'data' => [
            ['name' => "Budi {$r['page']}  , S.Kom", 'nip' => "19900101202001100{$r['page']}", 'enabled' => true],
            ['name' => 'Budi Honorer', 'nip' => null, 'enabled' => false],
        ],
        'meta' => ['total' => 4, 'per_page' => 2, 'current_page' => (int) $r['page'], 'last_page' => 2],
    ]));
});

it('mencari, pindah halaman, memilih, lalu menyimpan pegawai', function () {
    ($this->balas)();

    Livewire::test(Form::class)
        ->set('cari', ' budi ')->call('cariAsn')->assertHasNoErrors()
        ->assertSee('Budi 1, S.Kom')->assertSee('Halaman 1 dari 2, 4 orang')->assertSee('Akun nonaktif')
        ->set('cari', 'ketikan lain')->call('halaman', 2)
        ->assertSee('Budi 2, S.Kom')
        ->call('pilih', 0)
        ->assertSet('nama', 'Budi 2, S.Kom')->assertSet('nip', '199001012020011002')->assertSet('hasil', [])
        ->set('bidang_id', $this->bidang->id)
        ->call('simpan')->assertHasNoErrors();

    expect(Pegawai::sole()->nip)->toBe('199001012020011002');
    Http::assertSentCount(2);
    Http::assertSent(fn (Request $r) => $r->url() === 'https://nawasara.test/api/v1/keycloak/users?q=budi&page=2'
        && $r->hasHeader('Authorization', 'Bearer rahasia'));
});

it('menandai dan menolak NIP yang sudah terdaftar, tetapi NIP kosong boleh berulang', function () {
    ($this->balas)();
    kominfoPegawai($this->bidang, 'Budi', ['nip' => '199001012020011001']);
    kominfoPegawai($this->bidang, 'Honorer');

    $form = Livewire::test(Form::class)->set('cari', 'budi')->call('cariAsn')->assertSee('Sudah terdaftar')
        ->set(['nama' => 'Budi', 'nip' => '199001012020011001 ', 'bidang_id' => $this->bidang->id])
        ->call('simpan')->assertHasErrors('nip');

    $form->set('nip', '')->call('simpan')->assertHasNoErrors();
    expect(Pegawai::whereNull('nip')->count())->toBe(2);
});

it('memberi pesan saat kata terlalu pendek, layanan gagal, atau endpoint belum ada', function () {
    Http::fake(['*' => Http::response('rusak', 500)]);
    $form = Livewire::test(Form::class)->set('cari', 'bu')->call('cariAsn')->assertHasErrors('cari');
    Http::assertNothingSent();

    $form->set('cari', 'budi')->call('cariAsn')->assertSee('Data Nawasara tidak bisa diambil');

    $this->endpoint->update(['path' => '/lain']);
    $form->call('cariAsn')->assertSee('belum ada di Nawasara');
});
