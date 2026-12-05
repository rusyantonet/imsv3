<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCurrentProject;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Unit extends Model
{
    use HasUuids, BelongsToCurrentProject;

    protected $fillable = ['project_id', 'unit_no', 'type', 'notes', 'active'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    public function installation(): HasOne
    {
        return $this->hasOne(Installation::class);
    }

    public function replacements(): HasMany
    {
        return $this->hasMany(Replacement::class);
    }
}
