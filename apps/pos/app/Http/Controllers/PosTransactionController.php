<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Services\PosTransactionService;

class PosTransactionController extends Controller
{
    protected PosTransactionService $posService;

    public function __construct(PosTransactionService $posService)
    {
        $this->posService = $posService;
    }

    /**
     * Endpoint checkout kasir POS
     */
    public function checkout(Request $request): JsonResponse
    {
        $cashierId = $request->header('X-User-Id', '00000000-0000-0000-0000-000000000001');
        
        $result = $this->posService->processCheckout($request->all(), $cashierId);

        return response()->json([
            'success' => ($result['status_code'] ?? '') === 'SUCCESS',
            'data' => $result,
        ]);
    }
}
