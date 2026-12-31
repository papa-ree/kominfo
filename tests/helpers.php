<?php

use Bale\Kominfo\Enums\PeranApel;
use Bale\Kominfo\Models\Bidang;
use Bale\Kominfo\Models\Pegawai;
use Bale\Kominfo\Notifications\PesanKominfo;
use Bale\Wara\Models\WaraClient;
use Bale\Wara\Models\WaraRoute;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;

function kominfoBidang(string $nama, int $urutan = 0, int $petugas = 0, bool $kepala = true): Bidang
{
    $bidang = Bidang::create(['nama' => $nama, 'urutan' => $urutan])->refresh();

    if ($kepala) {
        kominfoPegawai($bidang, "Kepala {$nama}", ['is_kepala' => true, 'peran' => []]);
    }

    for ($i = 1; $i <= $petugas; $i++) {
        kominfoPegawai($bidang, sprintf('%s %02d', $nama, $i));
    }

    return $bidang;
}

function kominfoPegawai(Bidang $bidang, string $nama, array $isi = []): Pegawai
{
    return Pegawai::create($isi + [
        'bidang_id' => $bidang->id,
        'nama' => $nama,
        'peran' => array_column(PeranApel::petugas(), 'value'),
    ]);
}

function kominfoNyala(): void
{
    config(['kominfo.notify.enabled' => true]);
    $client = WaraClient::query()->firstOrCreate(
        ['name' => config('kominfo.notify.client_name')],
        ['type' => WaraClient::TYPE_SERVICE, 'is_active' => true],
    );
    (new WaraRoute)->forceFill([
        'client_id' => $client->getKey(),
        'purpose' => 'kominfo',
        'device_id' => 'uji',
        'outbound_enabled' => true,
        'inbound_webhook_enabled' => false,
    ])->save();
}

/** @return array<int, string> tujuan pesan yang masuk antrean */
function kominfoTujuan(): array
{
    $tujuan = [];
    Notification::assertSentOnDemand(PesanKominfo::class, function ($pesan, $channels, AnonymousNotifiable $ke) use (&$tujuan) {
        $tujuan[] = $ke->routes['wara'];

        return true;
    });

    return $tujuan;
}
