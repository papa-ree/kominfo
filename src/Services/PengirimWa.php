<?php

namespace Bale\Kominfo\Services;

use Bale\Kominfo\Models\Grup;
use Bale\Kominfo\Notifications\PesanKominfo;
use Bale\Wara\Models\WaraClient;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class PengirimWa
{
    public static function client(): ?WaraClient
    {
        return WaraClient::query()
            ->where('name', (string) config('kominfo.notify.client_name'))
            ->where('is_active', true)
            ->first();
    }

    public function siap(): bool
    {
        return config('kominfo.notify.enabled') && self::adaRute();
    }

    /** Tanpa rute, Wara menolak pesan di antrean dan pengguna tidak melihat galatnya. */
    public static function adaRute(): bool
    {
        return (bool) self::client()?->routes()
            ->where('purpose', (string) config('kominfo.notify.purpose'))
            ->where('outbound_enabled', true)
            ->exists();
    }

    /** Menandai satu kiriman. False berarti sudah pernah dikirim. */
    public function klaim(string $kunci): bool
    {
        return DB::table('kominfo_pengirimans')->insertOrIgnore([
            'kunci' => $kunci,
            'created_at' => now(),
        ]) === 1;
    }

    /** @return array<string, string> JID grup aktif => pesan */
    public function keGrup(string $pesan): array
    {
        return Grup::query()->where('is_active', true)->pluck('jid')
            ->mapWithKeys(fn (string $jid) => [$jid => $pesan])
            ->all();
    }

    /**
     * Pesan dicicil 5-10 detik per tujuan supaya nomor pengirim tidak dianggap spam.
     * shortcut: 60 tujuan butuh sekitar 7 menit, tambah nomor pengirim kalau penerima pribadi melebihi itu.
     *
     * @param  array<string|int, string>  $pesan  nomor atau JID => isi pesan
     */
    public function kirim(array $pesan, CarbonImmutable $batas): int
    {
        $jeda = 0;

        foreach ($pesan as $tujuan => $isi) {
            Notification::route('wara', (string) $tujuan)
                ->notify((new PesanKominfo($isi, $batas))->delay(now()->addSeconds($jeda)));

            $jeda += random_int(5, 10);
        }

        return count($pesan);
    }
}
