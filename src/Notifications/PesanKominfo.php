<?php

namespace Bale\Kominfo\Notifications;

use Bale\Kominfo\Services\PengirimWa;
use Bale\Wara\Models\WaraClient;
use Carbon\CarbonImmutable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class PesanKominfo extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $pesan, public CarbonImmutable $batas) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['wara'];
    }

    /** Antrean yang tertahan tidak boleh mengirim pengingat yang rentangnya sudah tutup. */
    public function shouldSend(object $notifiable, string $channel): bool
    {
        return now()->lt($this->batas);
    }

    public function toWara(object $notifiable): string
    {
        return $this->pesan;
    }

    public function waraClient(): ?WaraClient
    {
        return PengirimWa::client();
    }

    public function waraPurpose(): string
    {
        return (string) config('kominfo.notify.purpose');
    }
}
