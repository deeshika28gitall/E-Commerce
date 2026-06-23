<?php

namespace App\Http\Controllers;

use App\Support\PageCms;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CmsLiveContentController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $pageKey = (string) $request->query('page', '');

        abort_unless($pageKey !== '' && array_key_exists($pageKey, PageCms::definitions()), 404);

        return response()->json(PageCms::liveSnapshot($pageKey));
    }
}
