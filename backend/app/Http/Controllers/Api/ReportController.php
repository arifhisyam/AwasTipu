<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreReportRequest;
use App\Http\Resources\ReportResource;
use App\Services\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ReportController extends Controller
{
    public function __construct(private readonly ReportService $reports) {}

    public function store(StoreReportRequest $request): JsonResponse
    {
        $report = $this->reports->create(
            $request->user(),
            $request->safe()->except('evidences'),
            $request->file('evidences', []),
        );

        return (new ReportResource($report))->response()->setStatusCode(201);
    }

    /** GET /api/me/reports — only the logged-in user's own reports. */
    public function mine(Request $request): AnonymousResourceCollection
    {
        $reports = $request->user()->reports()
            ->with('entity')
            ->withCount('evidences')
            ->latest()
            ->paginate(20);

        return ReportResource::collection($reports);
    }
}
