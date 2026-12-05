<?php

namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Guide extends Model
{
    use HasUuids;

    protected $fillable = ['title', 'body', 'roles', 'is_public', 'active', 'sort', 'updated_by'];

    protected function casts(): array
    {
        return [
            'roles' => 'array',
            'is_public' => 'boolean',
            'active' => 'boolean',
            'sort' => 'integer',
        ];
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /** Artikel yang boleh dibaca user (null = tamu di halaman login). */
    public function scopeVisibleTo(Builder $query, ?User $user): Builder
    {
        $query->where('active', true);

        if ($user === null) {
            return $query->where('is_public', true);
        }

        if ($user->role === Role::Admin) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($user) {
            $q->whereNull('roles')
                ->orWhereJsonLength('roles', 0)
                ->orWhereJsonContains('roles', $user->role->value);
        });
    }
}
