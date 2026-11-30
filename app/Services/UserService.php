<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class UserService
{
    public function list(array $filters): Collection
    {
        $users = User::query();

        if (isset($filters['name'])) {
            $users->where('name', 'like', '%' . $filters['name'] . '%');
        }

        if (isset($filters['email'])) {
            $users->where('email', 'like', '%' . $filters['email'] . '%');
        }

        if (isset($filters['status'])) {
            $users->where('status', $filters['status']);
        }

        if (isset($filters['department_id'])) {
            $users->with('department')->where('department_id', $filters['department_id']);
        }

        return $users->get();
    }

    public function create(array $data): User
    {
        $user = User::create($data);

        return $user;
    }

    public function update(User $user, array $data): User
    {
        $user->update($data);

        return $user;
    }

    public function delete(User $user): bool
    {
        return $user->delete();
    }
}
