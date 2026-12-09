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
}
