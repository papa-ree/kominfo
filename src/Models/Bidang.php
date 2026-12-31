<?php

namespace Bale\Kominfo\Models;

use Bale\Core\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Bidang extends Model
{
    use HasUuids, LogsActivity;

    protected $table = 'kominfo_bidangs';

    protected $fillable = ['nama', 'urutan', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function pegawais(): HasMany
    {
        return $this->hasMany(Pegawai::class);
    }

    public function apels(): HasMany
    {
        return $this->hasMany(Apel::class);
    }
}
