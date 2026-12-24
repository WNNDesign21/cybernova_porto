<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Services\DynamicUiService;

class DynamicUiController extends Controller
{
    protected DynamicUiService $uiService;

    public function __construct(DynamicUiService $uiService)
    {
        $this->uiService = $uiService;
    }

    /**
     * Endpoint API murni sebagai Router untuk mengembalikan Dynamic UI Schema
     */
    public function getSchema(Request $request): JsonResponse
    {
        $userId = $request->header('X-User-Id', '00000000-0000-0000-0000-000000000001');
        $outletId = $request->header('X-Outlet-Id', null);
        $pageRoute = $request->query('route', '/pos');
        $locale = $request->query('locale', 'id');

        $schema = $this->uiService->getPageSchema($userId, $outletId, $pageRoute, $locale);

        return response()->json([
            'success' => true,
            'data' => $schema,
        ]);
    }
}
