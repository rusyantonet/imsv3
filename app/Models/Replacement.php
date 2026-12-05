<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCurrentProject;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Replacement extends Model
{
    use HasUuids, BelongsToCurrentProject;

    protected $fillable = [
        'project_id', 'unit_id', 'unit_no', 'device_id', 'device_name',
        'replaced_at', 'old_sn', 'new_sn', 'reason', 'note', 'photo',
        'created_by',
    ];

    protected function casts(): array
    {
        return ['replaced_at' => 'date'];
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
