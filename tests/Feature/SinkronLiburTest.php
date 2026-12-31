<?php

use Bale\Kominfo\Models\Libur;
use Bale\Kominfo\Services\SinkronLibur;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;

require_once __DIR__.'/../helpers.php';

beforeEach(function () {
    $this->travelTo('2027-01-04 08:00');
    $this->balas = function (array $tanggal): ?int {
        Http::swap(new Factory);
        Http::fake(['app.opica.id/*' => Http::response(['status' => 'success', 'data' => array_map(
            fn ($t) => ['holiday_date' => $t[0], 'description' => $t[1], 'holiday_type' => 'libur_nasional'],
            $tanggal,
        )])]);

        return app(SinkronLibur::class)->sinkron(2027);
    };
});

it('menyimpan libur dan hanya mengirim angka tahun', function () {
    expect(($this->balas)([['2027-01-01', 'Tahun Baru'], ['2027-08-17', 'Kemerdekaan']]))->toBe(2)
        ->and(Libur::where('is_libur', true)->pluck('tanggal')->sort()->values()->all())->toBe(['2027-01-01', '2027-08-17']);

    Http::assertSent(fn ($r) => $r->url() === 'https://app.opica.id/api-libur/api?year=2027');
});

it('menggabung keterangan untuk tanggal yang sama', function () {
    ($this->balas)([['2027-05-06', 'Kenaikan'], ['2027-05-06', 'Waisak']]);

    expect(Libur::sole()->keterangan)->toBe('Kenaikan, Waisak');
});

it('menghapus tanggal yang dicabut tetapi menjaga entri manual dan pilihan admin', function () {
    ($this->balas)([['2027-01-01', 'Tahun Baru'], ['2027-03-10', 'Cuti'], ['2027-08-17', 'Lama']]);
    Libur::where('tanggal', '2027-08-17')->first()->update(['is_libur' => false]);
    Libur::create(['tanggal' => '2027-08-11', 'keterangan' => 'Hari jadi', 'sumber' => 'manual']);
    Libur::create(['tanggal' => '2028-01-01', 'keterangan' => 'Tahun lain', 'sumber' => 'api']);

    ($this->balas)([['2027-01-01', 'Tahun Baru'], ['2027-08-17', 'Baru'], ['2027-08-11', 'Dari API']]);

    expect(Libur::pluck('keterangan', 'tanggal')->sortKeys()->all())->toBe([
        '2027-01-01' => 'Tahun Baru',
        '2027-08-11' => 'Hari jadi',
        '2027-08-17' => 'Baru',
        '2028-01-01' => 'Tahun lain',
    ])->and((bool) Libur::where('tanggal', '2027-08-17')->value('is_libur'))->toBeFalse();
});

it('mempertahankan data lama saat balasan tidak bisa dipakai', function (Closure $balasan) {
    ($this->balas)([['2027-01-01', 'Tahun Baru']]);

    Http::swap(new Factory);
    Http::fake(['*' => $balasan()]);

    expect(app(SinkronLibur::class)->sinkron(2027))->toBeNull()->and(Libur::count())->toBe(1);
})->with([
    'kosong' => [fn () => Http::response(['status' => 'success', 'count' => 0, 'data' => []])],
    'galat server' => [fn () => Http::response('rusak', 500)],
    'bukan json' => [fn () => Http::response('<html></html>')],
    'tahun lain' => [fn () => Http::response(['data' => [['holiday_date' => '2026-01-01', 'description' => 'x']]])],
    'tanggal rusak' => [fn () => Http::response(['data' => [['holiday_date' => 'besok', 'description' => 'x']]])],
    'putus' => [fn () => fn () => throw new ConnectionException('putus')],
]);

it('tetap sukses walau tahun depan belum punya data', function () {
    Http::fake(fn ($r) => Http::response(['data' => $r['year'] == 2027
        ? [['holiday_date' => '2027-01-01', 'description' => 'Tahun Baru']]
        : []]));

    $this->artisan('kominfo:sinkron-libur')->assertSuccessful();
    expect(Libur::count())->toBe(1);
});
