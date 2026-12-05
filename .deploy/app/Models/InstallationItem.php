<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Status, SN, dan foto satu device pada satu instalasi (pengganti kolom JSON `details`). */
class InstallationItem extends Model
{
    public const STATUS_INSTALLED = 'installed';
    public const STATUS_PENDING = 'pending';
    public const STATUS_NOT_REQUIRED = 'not_required';

    protected $fillable = ['installation_id', 'device_id', 'status', 'serial_number', 'photo'];

    public function installation(): BelongsTo
    {
        return $this->belongsTo(Installation::class);
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }
}
