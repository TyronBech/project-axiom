<?php

namespace App\Http\Controllers;

use App\Http\Requests\ItemApprovalRequest;
use App\Http\Requests\ItemRejectionRequest;
use App\Models\Request as RequestModel;
use App\Services\ItemRequestService;
use Illuminate\Http\Request;

class RequestApprovalController extends Controller
{
    public function approve(ItemApprovalRequest $formRequest, RequestModel $request, ItemRequestService $itemRequestService)
    {
        $validated = $formRequest->validated();
        $result = $itemRequestService->approve($request, $validated['remarks'] ?? null);

        return response()->json([
            'message' => 'Request approved successfully.',
            'data' => $result,
        ]);
    }

    public function reject(ItemRejectionRequest $formRequest, RequestModel $request, ItemRequestService $itemRequestService)
    {
        $validated = $formRequest->validated();
        $result = $itemRequestService->reject($request, $validated['remarks'] ?? null);

        return response()->json([
            'message' => 'Request rejected successfully.',
            'data' => $result,
        ]);
    }
}
