<?php

namespace App\Policies;

use App\Enums\RequestStatus;
use App\Models\Request;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class RequestPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('request.view');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Request $request): bool
    {
        return $user->can('request.view') && $request->requester_id === $user->id;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can('request.create');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Request $request): Response
    {
        if (!$user->can('request.update') || $request->requester_id !== $user->id) {
            return Response::deny();
        }

        if ($request->status === RequestStatus::APPROVED) {
            return Response::deny('Approved requests cannot be updated.');
        }

        if ($request->status === RequestStatus::REJECTED) {
            return Response::deny('Rejected requests cannot be updated.');
        }

        return Response::allow();
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Request $request): Response
    {
        if (!$user->can('request.delete') || $request->requester_id !== $user->id) {
            return Response::deny();
        }

        if ($request->status === RequestStatus::APPROVED) {
            return Response::deny('Approved requests cannot be deleted.');
        }

        return Response::allow();
    }

    /**
     * Determine whether the user can approve the model.
     */
    public function approve(User $user, Request $request): bool
    {
        return $user->can('request.approve') && $request->status !== RequestStatus::REJECTED;
    }

    /**
     * Determine whether the user can reject the model.
     */
    public function reject(User $user, Request $request): bool
    {
        return $user->can('request.reject') && $request->status !== RequestStatus::APPROVED;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Request $request): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Request $request): bool
    {
        return false;
    }
}
