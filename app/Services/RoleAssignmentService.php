<?php

namespace App\Services;

use App\Models\User;

class RoleAssignmentService
{
    public function assign(User $user, array $roles): void
    {
        $user->assignRole($roles);
    }

    public function update(User $user, array $roles): void
    {
        $user->syncRoles($roles);
    }

    public function remove(User $user, array $roles): void
    {
        $user->removeRole($roles);
    }
}
