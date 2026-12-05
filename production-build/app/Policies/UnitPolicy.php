<?php

namespace App\Policies;

/**
 * Halaman Master Unit hanya untuk Manager ke atas.
 * Daftar unit untuk form input instalasi (Engineer) diambil langsung
 * di InstallationController, bukan lewat policy ini.
 */
class UnitPolicy extends ManagerOnlyPolicy
{
}
