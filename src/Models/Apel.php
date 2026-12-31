<?php

namespace Bale\Kominfo\Models;

use Bale\Kominfo\Enums\PeranApel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Apel extends Model
{
    use HasUuids;

    protected $table = 'kominfo_apels';

    protected $fillable = ['tanggal', 'bidang_id', 'bidang_ditunda_id', 'alasan_tunda', 'is_terkunci', 'dikabarkan_at'];

    protected $casts = [
        'is_terkunci' => 'boolean',
        'dikabarkan_at' => 'datetime',
    ];

    public function bidang(): BelongsTo
    {
        return $this->belongsTo(Bidang::class);
    }

    public function bidangDitunda(): BelongsTo
    {
        return $this->belongsTo(Bidang::class, 'bidang_ditunda_id');
    }

    public function petugas(): HasMany
    {
        return $this->hasMany(ApelPetugas::class);
    }

    public function hari(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->tanggal);
    }

    /** @return array<int, ApelPetugas> urut sesuai susunan peran */
    public function susunan(): array
    {
        $petugas = $this->petugas->keyBy(fn (ApelPetugas $p) => $p->peran->value);

        return array_values(array_filter(array_map(
            fn (PeranApel $peran) => $petugas->get($peran->value),
            PeranApel::cases(),
        )));
    }
}
