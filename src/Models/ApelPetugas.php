<?php

namespace Bale\Kominfo\Models;

use Bale\Kominfo\Enums\PeranApel;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApelPetugas extends Model
{
    use HasUuids;

    protected $table = 'kominfo_apel_petugas';

    protected $fillable = ['apel_id', 'peran', 'pegawai_id'];

    protected $casts = ['peran' => PeranApel::class];

    public function apel(): BelongsTo
    {
        return $this->belongsTo(Apel::class);
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class);
    }
}
