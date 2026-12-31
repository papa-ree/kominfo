<?php

namespace Bale\Kominfo\Services;

use Bale\Nawasara\Models\NawasaraEndpoint;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class CariAsn
{
    private const PATH = 'api/v1/keycloak/users';

    /**
     * Koneksi dan token dibaca dari endpoint yang didaftarkan admin di menu Nawasara.
     *
     * @return array{data: array<int, array{nama: string, nip: ?string, aktif: bool}>, total: int, halaman: int, akhir: int}
     */
    public function cari(string $kata, int $halaman = 1): array
    {
        $endpoint = NawasaraEndpoint::query()->with('connection')->whereIn('path', [self::PATH, '/'.self::PATH])->first();

        if (blank($endpoint?->connection?->base_url)) {
            throw new RuntimeException(__('Endpoint :path belum ada di Nawasara > Endpoint.', ['path' => '/'.self::PATH]));
        }

        try {
            $isi = Http::withToken((string) $endpoint->connection->token)
                ->timeout(max(1, (int) ($endpoint->timeout ?: 5)))
                ->withoutRedirecting()
                ->acceptJson()
                ->get(rtrim($endpoint->connection->base_url, '/').'/'.self::PATH, ['q' => $kata, 'page' => $halaman])
                ->throw()
                ->json();
        } catch (Throwable $e) {
            // Pesan exception memuat URL berisi nama atau NIP yang dicari, jadi cukup kodenya.
            Log::warning('Kominfo: pencarian ASN gagal.', ['jenis' => $e::class, 'kode' => $e->getCode()]);

            throw new RuntimeException(__('Data Nawasara tidak bisa diambil. Coba lagi, atau isi pegawai manual.'));
        }

        if (! is_array($isi) || ! is_array($isi['data'] ?? null)) {
            throw new RuntimeException(__('Format data Nawasara tidak dikenali.'));
        }

        return [
            'data' => collect($isi['data'])
                ->filter(fn ($o) => is_array($o) && filled($o['name'] ?? null))
                ->map(fn (array $o) => [
                    'nama' => str_replace(' ,', ',', str($o['name'])->squish()->value()),
                    'nip' => filled($o['nip'] ?? null) ? (string) $o['nip'] : null,
                    'aktif' => (bool) ($o['enabled'] ?? true),
                ])
                ->values()->all(),
            'total' => (int) data_get($isi, 'meta.total', count($isi['data'])),
            'halaman' => (int) data_get($isi, 'meta.current_page', $halaman),
            'akhir' => max(1, (int) data_get($isi, 'meta.last_page', 1)),
        ];
    }
}
