<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\Models\Role;

class RoleService
{
    /**
     * List all roles.
     */
    public function listRoles(array $filters): Collection
    {
        $query = Role::query()
            ->when(isset($filters['name']), function ($query) use ($filters) {
                $query->where('name', 'like', '%' . $filters['name'] . '%');
            })
            ->get();

        Log::info('Roles retrieved successfully.', [$query]);
        return $query;
    }

    /**
     * Create a new role.
     */
    public function create(array $data): Role
    {
        $role = Role::create([
            'name' => $data['name'],
            'guard_name' => 'web',
        ]);
        if (isset($data['permissions'])) {
            $role->syncPermissions($data['permissions']);
        }
        Log::info('Role created successfully.', [$role]);
        return $role;
    }
}
