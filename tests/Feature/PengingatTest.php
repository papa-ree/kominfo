<?php

use Bale\Kominfo\Enums\JenisJadwal;
use Bale\Kominfo\Models\Grup;
use Bale\Kominfo\Models\Jadwal;
use Bale\Kominfo\Models\Libur;
use Bale\Kominfo\Notifications\PesanKominfo;
use Bale\Wara\Models\WaraRoute;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Notification;

require_once __DIR__.'/../helpers.php';

beforeEach(function () {
    $this->artisan('kominfo:install')->assertSuccessful();
    Notification::fake();
    kominfoNyala();
    Grup::create(['label' => 'Semua', 'jid' => '120363000000000001@g.us']);

    $this->jam = function (string $waktu): void {
        $this->travelTo(CarbonImmutable::parse($waktu));
        $this->artisan('kominfo:kirim-pengingat')->assertSuccessful();
    };
});

it('mengirim presensi saat dibuka dan 10 menit sebelum tutup', function (string $tanggal, array $menit) {
    Jadwal::query()->where('jenis', JenisJadwal::Aktivitas)->update(['is_active' => false]);
    $kena = [];

    foreach (['06', '07', '11', '13', '15', '16'] as $jam) {
        for ($m = 0; $m < 60; $m += 5) {
            $waktu = sprintf('%s:%02d', $jam, $m);
            $sebelum = Notification::sentNotifications();
            ($this->jam)("{$tanggal} {$waktu}");

            if (Notification::sentNotifications() !== $sebelum) {
                $kena[] = $waktu;
            }
        }
    }

    expect($kena)->toBe($menit);
})->with([
    'Kamis' => ['2027-01-14', ['07:00', '07:20', '15:45', '16:05']],
    'Jumat' => ['2027-01-15', ['06:30', '06:50', '11:30', '13:50']],
]);

it('diam pada akhir pekan, hari libur, saat dimatikan, dan tanpa client atau rute', function () {
    ($this->jam)('2027-01-16 07:05');

    $libur = Libur::create(['tanggal' => '2027-01-14', 'keterangan' => 'Uji', 'sumber' => 'manual']);
    ($this->jam)('2027-01-14 07:05');
    $libur->delete();

    config(['kominfo.notify.enabled' => false]);
    ($this->jam)('2027-01-14 07:05');
    config(['kominfo.notify.enabled' => true, 'kominfo.notify.client_name' => 'Tidak ada']);
    ($this->jam)('2027-01-14 07:05');
    config(['kominfo.notify.client_name' => 'Kominfo (Package)']);
    WaraRoute::query()->update(['outbound_enabled' => false]);
    ($this->jam)('2027-01-14 07:05');

    Notification::assertNothingSent();
});

it('tetap mengirim pada tanggal merah yang ditandai tetap masuk', function () {
    Libur::create(['tanggal' => '2027-01-14', 'keterangan' => 'Uji', 'sumber' => 'api', 'is_libur' => false]);
    ($this->jam)('2027-01-14 07:05');

    Notification::assertSentOnDemandTimes(PesanKominfo::class, 1);
});

it('memilih dua menit acak yang tetap, di dalam rentang, dan berjarak minimal 5 menit', function (string $selesai) {
    $jadwal = Jadwal::create(['jenis' => JenisJadwal::Aktivitas, 'hari' => [1], 'mulai' => '09:00', 'selesai' => $selesai]);
    $pasangan = [];

    for ($i = 0; $i < 300; $i++) {
        $hari = CarbonImmutable::parse('2027-01-04')->addDays($i);
        [$satu, $dua] = $jadwal->waktuKirim($hari);

        expect($satu->gte($hari->setTime(9, 0)))->toBeTrue()
            ->and($satu->diffInMinutes($dua))->toBeGreaterThanOrEqual(5)
            ->and($dua->lt($jadwal->batas($hari)))->toBeTrue()
            ->and($jadwal->waktuKirim($hari))->toEqual([$satu, $dua]);
        $pasangan[] = $satu->format('H:i').$dua->format('H:i');
    }

    expect(count(array_unique($pasangan)))->toBeGreaterThan(10);
})->with(['09:15', '09:30', '11:00']);

it('mengirim aktivitas tepat dua kali per rentang walau dicek tiap menit', function () {
    for ($m = 0; $m < 35; $m++) {
        ($this->jam)(sprintf('2027-01-14 09:%02d', $m));
    }

    Notification::assertSentOnDemandTimes(PesanKominfo::class, 2);
});

it('menyusul dengan satu pesan saja setelah scheduler sempat mati', function () {
    ($this->jam)('2027-01-14 07:25');
    ($this->jam)('2027-01-14 07:26');
    Notification::assertSentOnDemandTimes(PesanKominfo::class, 1);

    ($this->jam)('2027-01-14 07:30');
    Notification::assertSentOnDemandTimes(PesanKominfo::class, 1);
});

it('mengirim pribadi hanya ke pegawai aktif yang ikut, dengan jeda antar pesan', function () {
    $bidang = kominfoBidang('Aptika', kepala: false);
    kominfoPegawai($bidang, 'Ikut', ['nomor' => '0812-0000-0001', 'ikut_pengingat' => true]);
    kominfoPegawai($bidang, 'Tidak ikut', ['nomor' => '081200000002']);
    kominfoPegawai($bidang, 'Nonaktif', ['nomor' => '081200000003', 'ikut_pengingat' => true, 'is_active' => false]);

    ($this->jam)('2027-01-14 07:00');

    expect(kominfoTujuan())->toEqualCanonicalizing(['120363000000000001@g.us', '6281200000001']);

    $jeda = [];
    Notification::assertSentOnDemand(PesanKominfo::class, function ($pesan) use (&$jeda) {
        $jeda[] = (int) now()->diffInSeconds($pesan->delay);

        return true;
    });
    expect(max($jeda) - min($jeda))->toBeBetween(5, 10);
});

it('membuang pesan yang rentangnya sudah tutup', function () {
    $this->travelTo('2027-01-14 07:29:59');
    $pesan = new PesanKominfo('uji', CarbonImmutable::parse('2027-01-14 07:30'));

    expect($pesan->shouldSend(new stdClass, 'wara'))->toBeTrue();
    $this->travelTo('2027-01-14 07:30:00');
    expect($pesan->shouldSend(new stdClass, 'wara'))->toBeFalse();
});

it('tidak menimpa jam yang sudah diubah admin saat install ulang', function () {
    expect(Jadwal::count())->toBe(10);
    Jadwal::query()->where('mulai', '07:00')->update(['mulai' => '07:10']);

    $this->artisan('kominfo:install')->assertSuccessful();

    expect(Jadwal::count())->toBe(10)->and(Jadwal::where('mulai', '07:10')->exists())->toBeTrue();
});
