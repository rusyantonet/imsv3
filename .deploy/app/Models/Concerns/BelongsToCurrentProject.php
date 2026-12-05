<?php

namespace App\Models\Concerns;

use App\Models\Project;
use App\Support\CurrentProject;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Membatasi semua query model ke project aktif (fail-closed):
 * jika request web belum punya project aktif, hasilnya kosong.
 *
 * Untuk melewati scope (mis. laporan lintas project oleh Admin):
 *   Model::withoutGlobalScope('current_project')
 */
trait BelongsToCurrentProject
{
    protected static function bootBelongsToCurrentProject(): void
    {
        static::addGlobalScope('current_project', function (Builder $builder) {
            if (app()->runningInConsole()) {
                return; // artisan, queue, import data lama
            }

            $id = app(CurrentProject::class)->id();
            $table = $builder->getModel()->getTable();

            $id === null
                ? $builder->whereRaw('1 = 0')
                : $builder->where("{$table}.project_id", $id);
        });

        static::creating(function (Model $model) {
            if (empty($model->project_id)) {
                $model->project_id = app(CurrentProject::class)->id();
            }
        });
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
