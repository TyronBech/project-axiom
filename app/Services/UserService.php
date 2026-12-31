<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Cache;

class UserService
{

    private const string LIST_CACHE_KEY = 'users:v1:list:all';

    public function list(array $filters): array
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

        if ($filters !== []) {
            return $users->get()->toArray();
        }

        return Cache::remember(self::LIST_CACHE_KEY, 60, fn(): array => $users->get()->toArray());
    }

    public function create(array $data): User
    {
        $user = User::create($data);

        if ($user->wasRecentlyCreated) {
            Cache::forget(self::LIST_CACHE_KEY);
        }

        return $user;
    }

    public function update(User $user, array $data): User
    {
        if ($user->update($data)) {
            Cache::forget(self::LIST_CACHE_KEY);
        }

        return $user;
    }

    public function delete(User $user): bool
    {
        if (!$user->delete()) {
            return false;
        }

        Cache::forget(self::LIST_CACHE_KEY);

        return true;
    }
}
