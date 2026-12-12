<?php

namespace App\Services;

use App\Models\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class ItemRequestService
{
    /**
     * List requests based on the provided filters.
     *
     * @param array $filters
     * @return Collection
     */
    public function list(array $filters): Collection
    {
        $requests = Request::query();
        Log::info('Filters received in ItemRequestService: ', $filters);

        $requests->where('requester_id', Auth::id());

        if (isset($filters['title'])) {
            $requests->where('title', 'like', '%' . $filters['title'] . '%');
        }

        if (isset($filters['status'])) {
            $requests->where('status', $filters['status']);
        }

        if (isset($filters['priority'])) {
            $requests->where('priority', $filters['priority']);
        }

        return $requests->get();
    }
}
