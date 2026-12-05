<?php

namespace App\Enums;

enum Role: string
{
    case Admin = 'admin';
    case Manager = 'manager';
    case Engineer = 'engineer';
    case Viewer = 'viewer';

    public function isAdmin(): bool
    {
        return $this === self::Admin;
    }

    /** Admin atau Manager. */
    public function isManagerOrAbove(): bool
    {
        return in_array($this, [self::Admin, self::Manager], true);
    }

    /** Boleh input instalasi dan ganti perangkat (semua kecuali Viewer). */
    public function canWrite(): bool
    {
        return $this !== self::Viewer;
    }
}
