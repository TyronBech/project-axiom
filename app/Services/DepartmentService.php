<?php

namespace App\Services;

use App\Models\Department;
use Illuminate\Support\Facades\Cache;

class DepartmentService
{
    private const string LIST_CACHE_KEY = 'departments:v1:list:all';

    public function list(array $filters): array
    {
        $departments = Department::query();

        if (isset($filters['code'])) {
            return $departments->where('code', $filters['code'])
                        ->get()
                        ->toArray();
        }

        return Cache::remember(self::LIST_CACHE_KEY, 60, fn (): array => $departments->get()->toArray());
    }

    public function create(array $data): Department
    {
        $department = Department::create($data);

        if($department->wasRecentlyCreated) {
            Cache::forget(self::LIST_CACHE_KEY);
        }

        return $department;
    }

    public function update(Department $department, array $data): Department
    {
        if ($department->update($data)) {
            Cache::forget(self::LIST_CACHE_KEY);
        }

        return $department;
    }

    public function delete(Department $department): bool
    {
        if ($department->users()->exists() || !$department->delete()) {
            return false;
        }

        Cache::forget(self::LIST_CACHE_KEY);

        return true;
    }
}
