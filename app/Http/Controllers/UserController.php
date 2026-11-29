<?php

namespace App\Http\Controllers;

use App\Http\Requests\UserRequest;
use App\Http\Requests\UserStoreRequest;
use App\Http\Requests\UserUpdateRequest;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;

class UserController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(UserRequest $request, UserService $service)
    {
        $validated = $request->validated();

        if ($validated === false) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        return $service->list($validated);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
        public function store(UserStoreRequest $request, UserService $service)
        {
            $validated = $request->validated();
            $user = $service->create($validated);

            return response()->json($user, 201);
        }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UserUpdateRequest $request, User $user, UserService $service)
    {
        $validated = $request->validated();
        $user = $service->update($user, $validated);

        return response()->json($user);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(User $user, UserService $service)
    {
        Gate::authorize('delete', $user);
        
        $deleted = $service->delete($user);

        return $deleted ? response()->noContent() : response()->json(['message' => 'Failed to delete user'], 500);
    }
}
