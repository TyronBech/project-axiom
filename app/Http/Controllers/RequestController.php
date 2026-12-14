<?php

namespace App\Http\Controllers;

use App\Http\Requests\ItemRequest;
use App\Http\Requests\ItemStoreRequest;
use App\Http\Requests\ItemUpdateRequest;
use App\Models\Request as ModelsRequest;
use App\Services\ItemRequestService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;

class RequestController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(ItemRequest $request, ItemRequestService $service)
    {
        $validated = $request->validated();

        $requests = $service->list($validated);

        return response()->json($requests);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(ItemStoreRequest $request, ItemRequestService $service)
    {
        $validated = $request->validated();

        $newRequest = $service->create($validated);

        return response()->json($newRequest, 201);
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
    public function update(ItemUpdateRequest $itemRequest, ModelsRequest $request, ItemRequestService $service)
    {
        $validated = $itemRequest->validated();

        $updatedRequest = $service->update($request, $validated);

        return response()->json($updatedRequest);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(ModelsRequest $request, ItemRequestService $service)
    {
        Gate::authorize('delete', $request);

        $result = $service->delete($request);

        if(!$result) {
            Log::error('Failed to delete request with ID: ' . $request->id);
            return response()->json(['message' => 'Failed to delete the request.'], 500);
        }

        return response()->noContent();
    }
}
