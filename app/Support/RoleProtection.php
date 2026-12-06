<?php

namespace App\Support;

use App\Enums\RoleName;
use App\Exceptions\BusinessRuleException;
use Spatie\Permission\Models\Role;

/**
 * Protects the main admin role (rule R13): it cannot be edited, deleted,
 * or have its permissions changed through the API.
 */
class RoleProtection
{
    public static function ensureNotProtected(Role $role): void
    {
        if ($role->name === RoleName::Admin->value) {
            throw new BusinessRuleException(
                'PROTECTED_ROLE',
                'The main admin role cannot be modified or deleted.',
                403
            );
        }
    }
}
