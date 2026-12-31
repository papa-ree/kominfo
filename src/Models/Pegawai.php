<?php

namespace Bale\Kominfo\Models;

use Bale\Core\Models\UserProfile;
use Bale\Core\Traits\LogsActivity;
use Bale\Kominfo\Enums\PeranApel;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Support\LogOptions;

class Pegawai extends Model
{
    use HasUuids, LogsActivity;

    protected $table = 'kominfo_pegawais';

    protected $fillable = ['bidang_id', 'nama', 'nip', 'nomor', 'is_kepala', 'peran', 'ikut_pengingat', 'is_active'];

    protected $hidden = ['nomor'];

    protected $casts = [
        'nomor' => 'encrypted',
        'is_kepala' => 'boolean',
        'peran' => 'array',
        'ikut_pengingat' => 'boolean',
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $pegawai) {
            $nomor = UserProfile::normalize($pegawai->nomor);

            // Hasil enkripsi selalu berbeda, jadi hanya ditulis bila nomornya memang berubah.
            if ($nomor !== $pegawai->nomor) {
                $pegawai->nomor = $nomor;
            }
        });
    }

    /** Nomor telepon tidak ikut dicatat karena cast `encrypted` membuatnya terbaca polos di log. */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['bidang_id', 'nama', 'is_kepala', 'peran', 'ikut_pengingat', 'is_active'])
            ->logOnlyDirty()
            ->dontLogIfAttributesChangedOnly(['updated_at', 'nomor']);
    }

    public function bidang(): BelongsTo
    {
        return $this->belongsTo(Bidang::class);
    }

    public function tugas(): HasMany
    {
        return $this->hasMany(ApelPetugas::class);
    }

    public function bolehPeran(PeranApel $peran): bool
    {
        return ! $this->is_kepala && in_array($peran->value, $this->peran ?? [], true);
    }

    public function nomorTersamar(): ?string
    {
        return $this->nomor ? '••••'.substr($this->nomor, -4) : null;
    }
}
