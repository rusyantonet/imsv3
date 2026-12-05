<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCurrentProject;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Installation extends Model
{
    use HasUuids, BelongsToCurrentProject;

    protected $fillable = [
        'project_id', 'unit_id', 'unit_no', 'installed_at', 'remarks',
        'created_by', 'updated_by',
    ];

    protected function casts(): array
    {
        return ['installed_at' => 'date'];
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(InstallationItem::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
