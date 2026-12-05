<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCurrentProject;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Device extends Model
{
    use HasUuids, BelongsToCurrentProject;

    protected $fillable = ['project_id', 'name', 'need_sn', 'need_photo', 'active', 'sort'];

    protected function casts(): array
    {
        return [
            'need_sn' => 'boolean',
            'need_photo' => 'boolean',
            'active' => 'boolean',
            'sort' => 'integer',
        ];
    }
}
