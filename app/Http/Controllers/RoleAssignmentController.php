<?php

namespace App\Http\Controllers;

use App\Http\Requests\RoleAssignmentRequest;
use App\Models\User;
use App\Services\RoleAssignmentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class RoleAssignmentController extends Controller
{
    public function index()
    {

    }

    public function assign(RoleAssignmentRequest $request, User $user, RoleAssignmentService $roleAssignmentService)
    {
        Gate::authorize('updateRoles', $user);

        $validated = $request->validated();

        $roleAssignmentService->assign($user, $validated['roles']);

        return response()->json(['message' => 'Roles assigned successfully.'], 200);
    }

    public function update(RoleAssignmentRequest $request, User $user, RoleAssignmentService $roleAssignmentService)
    {
        Gate::authorize('updateRoles', $user);

        $validated = $request->validated();

        $roleAssignmentService->update($user, $validated['roles']);

        return response()->json(['message' => 'Roles updated successfully.'], 200);
    }

    public function remove(RoleAssignmentRequest $request, User $user, RoleAssignmentService $roleAssignmentService)
    {
        Gate::authorize('updateRoles', $user);

        $validated = $request->validated();

        $roleAssignmentService->remove($user, $validated['roles']);

        return response()->json(['message' => 'Roles removed successfully.'], 200);
    }
}
