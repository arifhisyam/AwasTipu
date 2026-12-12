<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ListReportsRequest;
use App\Http\Requests\Admin\RejectReportRequest;
use App\Http\Resources\AdminReportResource;
use App\Models\Report;
use App\Services\ReportReviewService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ReportController extends Controller
{
    public function __construct(private readonly ReportReviewService $reviews) {}

    /** GET /api/admin/reports?status=pending */
    public function index(ListReportsRequest $request): AnonymousResourceCollection
    {
        return AdminReportResource::collection($this->reviews->list($request->status()));
    }

    /** GET /api/admin/reports/{report} */
    public function show(Report $report): AdminReportResource
    {
        return new AdminReportResource($this->reviews->detail($report));
    }

    /** PATCH /api/admin/reports/{report}/approve */
    public function approve(Request $request, Report $report): AdminReportResource
    {
        return new AdminReportResource($this->reviews->approve($report, $request->user()));
    }

    /** PATCH /api/admin/reports/{report}/reject */
    public function reject(RejectReportRequest $request, Report $report): AdminReportResource
    {
        return new AdminReportResource($this->reviews->reject($report, $request->user(), $request->validated('reason')));
    }
}
