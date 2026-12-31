<?php

use Bale\Kominfo\Enums\PeranApel;
use Bale\Kominfo\Models\Apel;
use Bale\Kominfo\Models\ApelPetugas;
use Bale\Kominfo\Models\Grup;
use Bale\Kominfo\Models\Libur;
use Bale\Kominfo\Models\Pegawai;
use Bale\Kominfo\Services\PengabarApel;
use Bale\Kominfo\Services\PenyusunApel;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Notification;

require_once __DIR__.'/../helpers.php';

beforeEach(function () {
    // Sabtu, jadi Senin pertama adalah 4 Januari 2027.
    $this->travelTo('2027-01-02 08:00');
    $this->susun = fn () => app(PenyusunApel::class)->susun();
    $this->apel = fn (string $tanggal) => Apel::with(['bidang', 'petugas.pegawai'])->where('tanggal', $tanggal)->firstOrFail();
    $this->isi = fn (string $tanggal) => ($this->apel)($tanggal)->petugas->mapWithKeys(fn ($p) => [$p->peran->value => $p->pegawai?->nama])->all();
    $this->urutan = fn () => Apel::with('bidang')->orderBy('tanggal')->get()->mapWithKeys(fn ($a) => [$a->tanggal => $a->bidang->nama])->all();
});

it('membagi tugas rata selama 52 Senin tanpa peran ganda', function (int $petugas) {
    kominfoBidang('A', 1, $petugas);
    kominfoBidang('B', 2, $petugas);

    for ($i = 0; $i < 52; $i++) {
        ($this->susun)();
        $this->travel(1)->weeks();
    }

    $petugasApel = ApelPetugas::with(['pegawai', 'apel'])->whereRelation('apel', 'tanggal', '<', now()->toDateString())->get();
    $tugas = $petugasApel->where('peran', '!=', PeranApel::Pembina);

    expect($petugasApel->groupBy('apel_id'))->toHaveCount(52)
        ->and($tugas->whereNull('pegawai_id'))->toBeEmpty();

    foreach ($petugasApel->groupBy('apel_id') as $satuApel) {
        expect($satuApel->pluck('pegawai_id')->unique())->toHaveCount(6);
    }

    foreach ($tugas->groupBy('pegawai.bidang_id') as $satuBidang) {
        $jumlah = $satuBidang->countBy('pegawai_id');
        expect($jumlah)->toHaveCount($petugas)->and($jumlah->max() - $jumlah->min())->toBeLessThanOrEqual(1);
    }
})->with([5, 7, 12]);

it('menjadikan kepala bidang pembina dan tidak pernah petugas', function () {
    kominfoBidang('A', 1, 5);
    kominfoBidang('B', 2, 5, kepala: false);
    ($this->susun)();

    expect(($this->isi)('2027-01-04')['pembina'])->toBe('Kepala A')
        ->and(($this->isi)('2027-01-11')['pembina'])->toBeNull()
        ->and(ApelPetugas::where('peran', '!=', 'pembina')->whereRelation('pegawai', 'is_kepala', true)->exists())->toBeFalse();
});

it('mematuhi centang peran walau orang lain harus digeser', function () {
    $a = kominfoBidang('A', 1);
    kominfoPegawai($a, 'Khusus Ajudan', ['peran' => ['ajudan']]);
    kominfoPegawai($a, 'Khusus Pemimpin', ['peran' => ['pemimpin']]);
    kominfoPegawai($a, 'Tanpa Peran', ['peran' => []]);
    foreach (['Aa', 'Ab', 'Ac'] as $nama) {
        kominfoPegawai($a, $nama);
    }

    for ($i = 0; $i < 10; $i++) {
        ($this->susun)();
        $this->travel(1)->weeks();
    }

    foreach (Apel::all() as $apel) {
        $isi = ($this->isi)($apel->tanggal);
        expect($isi['ajudan'])->toBe('Khusus Ajudan')
            ->and($isi['pemimpin'])->toBe('Khusus Pemimpin')
            ->and($isi)->not->toContain(null)->not->toContain('Tanpa Peran');
    }
});

it('mengosongkan peran saat staf bidang kurang, tanpa mengambil dari bidang lain', function () {
    kominfoBidang('A', 1, 3);
    kominfoBidang('B', 2, 5);
    ($this->susun)();

    $petugas = ($this->apel)('2027-01-04')->petugas->where('peran', '!=', PeranApel::Pembina);

    expect($petugas->whereNotNull('pegawai_id'))->toHaveCount(3)
        ->and($petugas->filter(fn ($p) => str_starts_with((string) $p->pegawai?->nama, 'A')))->toHaveCount(3);
});

it('melewati Senin libur tanpa menghanguskan giliran', function () {
    kominfoBidang('A', 1, 5);
    kominfoBidang('B', 2, 5);
    ($this->susun)();
    Apel::where('tanggal', '2027-01-11')->update(['is_terkunci' => true]);

    Libur::create(['tanggal' => '2027-01-11', 'keterangan' => 'Uji', 'sumber' => 'manual']);
    ($this->susun)();

    expect(($this->urutan)())->toBe(['2027-01-04' => 'A', '2027-01-18' => 'B', '2027-01-25' => 'A', '2027-02-01' => 'B']);
});

it('memberi bidang yang ditunda giliran terdekat', function () {
    kominfoBidang('A', 1, 5);
    $b = kominfoBidang('B', 2, 5);
    kominfoBidang('C', 3, 5);
    ($this->susun)();

    app(PenyusunApel::class)->tunda(($this->apel)('2027-01-04'), $b, 'Dinas luar');

    $apel = ($this->apel)('2027-01-04');
    expect(($this->urutan)())->toBe(['2027-01-04' => 'B', '2027-01-11' => 'A', '2027-01-18' => 'C', '2027-01-25' => 'B'])
        ->and($apel->bidangDitunda->nama)->toBe('A')
        ->and($apel->is_terkunci)->toBeTrue()
        ->and(($this->isi)('2027-01-04')['pembina'])->toBe('Kepala B');
});

it('tidak mengubah jadwal terkunci atau yang sudah dikabarkan', function () {
    $a = kominfoBidang('A', 1, 6);
    ($this->susun)();
    Apel::where('tanggal', '2027-01-04')->update(['dikabarkan_at' => now()]);
    Apel::where('tanggal', '2027-01-11')->update(['is_terkunci' => true]);
    $lama = [($this->isi)('2027-01-04'), ($this->isi)('2027-01-11')];

    kominfoPegawai($a, 'A 00 baru');
    ($this->susun)();

    expect([($this->isi)('2027-01-04'), ($this->isi)('2027-01-11')])->toBe($lama)
        ->and(($this->isi)('2027-01-18'))->toContain('A 00 baru');
});

it('mengganti petugas dan mendahulukan yang diganti di giliran berikutnya', function () {
    kominfoBidang('A', 1, 7);
    ($this->susun)();
    $apel = ($this->apel)('2027-01-04');
    $diganti = $apel->petugas->firstWhere('peran', PeranApel::Mc)->pegawai;
    $pengganti = app(PenyusunApel::class)->pilihan($apel, PeranApel::Mc)->firstWhere('nama', 'A 07');

    app(PenyusunApel::class)->gantiPetugas($apel, PeranApel::Mc, $pengganti);

    expect(($this->isi)('2027-01-04')['mc'])->toBe('A 07')
        ->and(($this->isi)('2027-01-11'))->toContain($diganti->nama);
});

it('menolak pengganti yang tidak dicentang, kepala bidang, sudah bertugas, atau dari bidang lain', function () {
    $a = kominfoBidang('A', 1, 5);
    $ajudan = kominfoPegawai($a, 'Khusus Ajudan', ['peran' => ['ajudan']]);
    $lain = kominfoBidang('B', 2, 1)->pegawais()->get();
    ($this->susun)();
    $apel = ($this->apel)('2027-01-04');
    $bertugas = $apel->petugas->firstWhere('peran', PeranApel::Uud)->pegawai;

    foreach ([$ajudan, Pegawai::where('is_kepala', true)->first(), $bertugas, ...$lain] as $orang) {
        expect(fn () => app(PenyusunApel::class)->gantiPetugas($apel, PeranApel::Mc, $orang))->toThrow(InvalidArgumentException::class);
    }

    expect(app(PenyusunApel::class)->pilihan($apel, PeranApel::Pembina)->pluck('bidang_id')->unique()->all())->toBe([$a->id]);
});

it('menolak perubahan apel yang sudah lewat', function () {
    $a = kominfoBidang('A', 1, 5);
    $b = kominfoBidang('B', 2, 5);
    ($this->susun)();
    $apel = ($this->apel)('2027-01-04');
    $this->travelTo('2027-01-05 08:00');

    expect(fn () => app(PenyusunApel::class)->tunda($apel, $b, 'x'))->toThrow(InvalidArgumentException::class);
});

it('mengabari Kamis ke grup dan petugas, Minggu ke petugas, masing-masing sekali', function () {
    Notification::fake();
    kominfoNyala();
    Grup::create(['label' => 'Semua', 'jid' => '120363000000000001@g.us']);
    $a = kominfoBidang('A', 1, 5);
    foreach ($a->pegawais as $i => $p) {
        $p->update(['nomor' => '08120000000'.$i]);
    }
    $this->travelTo('2027-01-07 13:55');
    ($this->susun)();
    $kabari = function (string $waktu): int {
        $this->travelTo(CarbonImmutable::parse($waktu));

        return app(PengabarApel::class)->kabariTerjadwal();
    };

    expect($kabari('2027-01-07 13:55'))->toBe(0)
        ->and($kabari('2027-01-07 14:00'))->toBe(7)
        ->and($kabari('2027-01-07 14:05'))->toBe(0)
        ->and(($this->apel)('2027-01-11')->dikabarkan_at)->not->toBeNull()
        ->and($kabari('2027-01-10 15:55'))->toBe(0)
        ->and($kabari('2027-01-10 16:00'))->toBe(6)
        ->and($kabari('2027-01-10 16:05'))->toBe(0);
});

it('mengirim kabar perubahan hanya kalau jadwal sudah dikabarkan', function () {
    Notification::fake();
    kominfoNyala();
    Grup::create(['label' => 'Semua', 'jid' => '120363000000000001@g.us']);
    $a = kominfoBidang('A', 1, 6);
    foreach ($a->pegawais as $i => $p) {
        $p->update(['nomor' => '08120000000'.$i]);
    }
    ($this->susun)();
    $apel = ($this->apel)('2027-01-04');
    $lama = $apel->petugas->pluck('pegawai_id')->filter()->all();
    $baru = app(PenyusunApel::class)->pilihan($apel, PeranApel::Mc)->firstWhere('nama', 'A 06');
    app(PenyusunApel::class)->gantiPetugas($apel, PeranApel::Mc, $baru);

    expect(app(PengabarApel::class)->kabariPerubahan($apel, $lama))->toBe(0);

    $apel->update(['dikabarkan_at' => now()]);
    app(PengabarApel::class)->kabariPerubahan($apel, $lama);
    expect(kominfoTujuan())->toEqualCanonicalizing(['120363000000000001@g.us', $baru->nomor]);
});

it('mengirim kabar manual sekali, lalu menolak kiriman beruntun, apel yang lewat, dan rute yang belum ada', function () {
    Notification::fake();
    $this->travelTo('2026-12-30 09:00');
    $a = kominfoBidang('A', 1, 5);
    $a->pegawais()->where('is_kepala', true)->first()->update(['nomor' => '081200000001']);
    ($this->susun)();
    $kirim = fn () => app(PengabarApel::class)->kabariManual(($this->apel)('2027-01-04'));

    expect($kirim)->toThrow(InvalidArgumentException::class, 'belum siap');
    kominfoNyala();
    expect(($this->apel)('2027-01-04')->dikabarkan_at)->toBeNull();

    Grup::create(['label' => 'Semua', 'jid' => '120363000000000001@g.us']);
    expect($kirim())->toBe(2)
        ->and(kominfoTujuan())->toHaveCount(2)->toContain('120363000000000001@g.us')
        ->and(($this->apel)('2027-01-04')->dikabarkan_at)->not->toBeNull()
        ->and($kirim)->toThrow(InvalidArgumentException::class, 'baru saja dikirim');

    $this->travelTo('2026-12-30 09:06');
    expect($kirim())->toBe(2);

    $this->travelTo('2027-01-04 07:00');
    expect($kirim)->toThrow(InvalidArgumentException::class, 'sudah lewat');
});
