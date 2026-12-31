<?php

namespace Bale\Kominfo\Models;

use Bale\Core\Traits\LogsActivity;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Support\LogOptions;

/**
 * `tanggal` sengaja tanpa cast: string Y-m-d bisa dibandingkan langsung di
 * MySQL maupun SQLite.
 */
class Libur extends Model
{
    use HasUuids, LogsActivity;

    public const SUMBER_API = 'api';

    public const SUMBER_MANUAL = 'manual';

    protected $table = 'kominfo_liburs';

    protected $fillable = ['tanggal', 'keterangan', 'sumber', 'is_libur', 'disinkron_at'];

    protected $casts = [
        'is_libur' => 'boolean',
        'disinkron_at' => 'datetime',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['tanggal', 'keterangan', 'sumber', 'is_libur'])
            ->logOnlyDirty()
            ->dontLogIfAttributesChangedOnly(['updated_at', 'disinkron_at']);
    }

    public static function pada(CarbonInterface $tanggal): bool
    {
        return static::query()
            ->where('tanggal', $tanggal->toDateString())
            ->where('is_libur', true)
            ->exists();
    }
}
