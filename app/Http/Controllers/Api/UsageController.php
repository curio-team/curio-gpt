<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\UsageLimitService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UsageController extends Controller
{
    public function __construct(private readonly UsageLimitService $usageLimits) {}

    /**
     * What the signed in user has used and has left on the given models.
     */
    public function show(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'models' => ['required', 'array', 'max:50'],
            'models.*' => ['required', 'string', 'max:100'],
        ]);

        return response()->json($this->usageLimits->summary($request->user(), $validated['models']));
    }
}
