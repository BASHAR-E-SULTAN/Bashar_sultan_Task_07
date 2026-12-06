<?php

namespace App\Enums;

/**
 * Names of the four base roles created by the seeders.
 * Routes are protected by permissions, not by these names.
 * The names are only used to find or protect a role (for example, the main admin role).
 */
enum RoleName: string
{
    case Admin = 'admin';
    case Reception = 'reception';
    case Doctor = 'doctor';
    case Patient = 'patient';
}
