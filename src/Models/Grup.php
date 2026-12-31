<?php

namespace Bale\Kominfo\Models;

use Bale\Core\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Grup extends Model
{
    use HasUuids, LogsActivity;

    protected $table = 'kominfo_grups';

    protected $fillable = ['label', 'jid', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];
}
