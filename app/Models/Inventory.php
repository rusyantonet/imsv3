<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCurrentProject;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Inventory extends Model
{
    use HasUuids, BelongsToCurrentProject;

    public const TYPES = [
        'tools',
        'consumables',
    ];

    public const UNITS = [
        'ea',
        'set',
    ];

    public const STATUSES = [
        'bagus',
        'rusak',
        'hilang',
        'lainnya',
    ];

    protected $fillable = [
        'project_id',
        'type',
        'name',
        'quantity',
        'unit',
        'status',
        'remarks',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
        ];
    }
}