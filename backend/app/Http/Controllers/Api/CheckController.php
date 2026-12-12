<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCheckRequest;
use App\Http\Resources\CheckResource;
use App\Models\Check;
use App\Services\CheckService;
use Illuminate\Http\JsonResponse;

class CheckController extends Controller
{
    public function __construct(private readonly CheckService $checks) {}

    public function store(StoreCheckRequest $request): JsonResponse
    {
        // Login is optional: attach the user when a valid token is sent.
        $check = $this->checks->check($request->validated('text'), auth('sanctum')->user());

        return (new CheckResource($this->checks->result($check)))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Check $check): CheckResource
    {
        return new CheckResource($this->checks->result($check));
    }
}
