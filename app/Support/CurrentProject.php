<?php

namespace App\Support;

use App\Models\Project;

/**
 * Menyimpan project aktif selama satu request.
 * Didaftarkan sebagai singleton di AppServiceProvider.
 */
class CurrentProject
{
    protected ?Project $project = null;

    public function set(Project $project): void
    {
        $this->project = $project;
    }

    public function get(): ?Project
    {
        return $this->project;
    }

    public function id(): ?string
    {
        return $this->project?->getKey();
    }
}
