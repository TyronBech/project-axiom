<?php

namespace App\Http\Controllers;

use App\Http\Requests\RoleRequest;
use App\Http\Requests\RoleStoreRequest;
use App\Http\Requests\RoleUpdateRequest;
use App\Services\RoleService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(RoleRequest $request, RoleService $roleService)
    {
        $validated = $request->validated();
        $roles = $roleService->listRoles($validated);

        return $roles;
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(RoleStoreRequest $request, RoleService $roleService)
    {
        $validated = $request->validated();
        $role = $roleService->create($validated);

        return response()->json([
            'message' => 'Role created successfully',
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(RoleUpdateRequest $request, RoleService $roleService, Role $role)
    {
        $validated = $request->validated();
        $role = $roleService->update($role, $validated);

        return response()->json([
            'message' => 'Role updated successfully',
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Role $role)
    {
        Gate::authorize('delete', $role);

        $role->delete();

        return response()->noContent();
    }
}
