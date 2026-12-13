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

    public function create(array $data): Request
    {
        $request = Request::create([
            'request_number' => 'REQ-' . date('Y-m-d') . '-' .  strtoupper(uniqid()),
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'priority' => $data['priority'] ?? 'medium',
            'requester_id' => Auth::id(),
            'department_id' => Auth::user()->department_id,
        ]);

        $request->items()->createMany($data['items']);

        return $request;
    }

    public function update(Request $request, array $data): Request
    {
        $request->update([
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'priority' => $data['priority'] ?? 'medium',
        ]);

        if (isset($data['items'])) {
            foreach ($data['items'] as $itemData) {
                if (isset($itemData['id'])) {
                    $item = $request->items()->find($itemData['id']);
                    if ($item) {
                        $item->update($itemData);
                    }
                } else {
                    $request->items()->create($itemData);
                }
            }
        }

        return $request;
    }

    public function delete(Request $request): bool
    {
        return $request->delete();
    }

    public function approve(Request $request, string|null $data): Request
    {
        $request->update([
            'status' => 'approved',
        ]);

        $request->approvals()->create([
            'approver_id' => Auth::id(),
            'status' => 'approved',
            'remarks' => $data ?? null,
        ]);

        return $request;
    }

    public function reject(Request $request, string|null $data): Request
    {
        $request->update([
            'status' => 'rejected',
        ]);

        $request->approvals()->create([
            'approver_id' => Auth::id(),
            'status' => 'rejected',
            'remarks' => $data ?? null,
        ]);

        return $request;
    }
}
