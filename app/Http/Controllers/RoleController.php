<?php

namespace App\Http\Controllers;

use App\Http\Requests\RoleRequest;
use App\Http\Requests\RoleStoreRequest;
use App\Services\RoleService;
use Illuminate\Http\Request;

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
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
