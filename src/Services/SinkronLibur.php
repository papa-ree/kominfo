<?php

namespace Bale\Kominfo\Services;

use Bale\Kominfo\Models\Libur;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Throwable;

class SinkronLibur
{
    /**
     * Jumlah tanggal yang diterima, atau null bila balasan tidak bisa dipakai.
     * Balasan yang tidak bisa dipakai tidak mengubah data yang sudah ada.
     */
    public function sinkron(int $tahun): ?int
    {
        $data = $this->ambil($tahun);

        if ($data === null) {
            return null;
        }

        DB::transaction(function () use ($data, $tahun) {
            foreach ($data as $tanggal => $keterangan) {
                $libur = Libur::query()->firstOrNew(['tanggal' => $tanggal], ['sumber' => Libur::SUMBER_API]);

                if ($libur->sumber === Libur::SUMBER_API) {
                    $libur->fill(['keterangan' => $keterangan, 'disinkron_at' => now()])->save();
                }
            }

            Libur::query()
                ->where('sumber', Libur::SUMBER_API)
                ->whereBetween('tanggal', ["{$tahun}-01-01", "{$tahun}-12-31"])
                ->whereNotIn('tanggal', array_keys($data))
                ->delete();
        });

        return count($data);
    }

    /** @return array<string, string>|null tanggal => keterangan */
    private function ambil(int $tahun): ?array
    {
        try {
            $isi = Http::timeout(15)->acceptJson()
                ->get((string) config('kominfo.libur.url'), ['year' => $tahun])
                ->throw()
                ->json('data');
        } catch (Throwable $e) {
            Log::warning('Kominfo: API libur gagal dihubungi.', ['tahun' => $tahun, 'pesan' => $e->getMessage()]);

            return null;
        }

        // Tahun yang belum punya SKB dibalas sukses dengan data kosong, jadi kosong dianggap tidak terpakai.
        $rusak = Validator::make(['data' => $isi], [
            'data' => ['required', 'array', 'min:1'],
            'data.*.holiday_date' => ['required', 'date_format:Y-m-d', "after_or_equal:{$tahun}-01-01", "before_or_equal:{$tahun}-12-31"],
            'data.*.description' => ['required', 'string'],
        ])->fails();

        if ($rusak) {
            Log::warning('Kominfo: data API libur kosong atau tidak sesuai.', ['tahun' => $tahun]);

            return null;
        }

        return collect($isi)
            ->groupBy('holiday_date')
            ->map(fn ($baris) => Str::limit($baris->pluck('description')->unique()->implode(', '), 250))
            ->all();
    }
}
