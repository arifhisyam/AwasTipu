<?php

namespace App\Services;

use App\Enums\ReportStatus;
use App\Models\Report;
use App\Models\ReportedEntity;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Admin verification of fraud reports (CLAUDE.md §3, §5).
 *
 * - Only PENDING reports can be reviewed; a decision is final. This keeps
 *   verified_report_count consistent and avoids double counting.
 * - Approve: increments the entity's verified_report_count. From then on the
 *   entity matches in checks (CheckService only looks at approved reports).
 * - Reject: stores the reason; verified_report_count is not touched.
 */
class ReportReviewService
{
    /**
     * Review queue / history. Pending is first-in-first-out (oldest waits least);
     * reviewed reports show the most recent decisions first.
     *
     * @return LengthAwarePaginator<int, Report>
     */
    public function list(ReportStatus $status, int $perPage = 20): LengthAwarePaginator
    {
        $query = Report::query()
            ->where('status', $status)
            ->with(['entity', 'user', 'reviewer'])
            ->withCount('evidences');

        $status === ReportStatus::Pending
            ? $query->oldest()->oldest('id')
            : $query->latest('reviewed_at')->latest('id');

        return $query->paginate($perPage)->withQueryString();
    }

    /** Everything an admin needs to decide: reporter, evidence, and other reports on the same entity. */
    public function detail(Report $report): Report
    {
        return $report->load([
            'user',
            'reviewer',
            'evidences',
            'entity' => fn ($query) => $query->withCount([
                'reports as pending_reports_count' => fn ($q) => $q->where('status', ReportStatus::Pending),
                'reports as rejected_reports_count' => fn ($q) => $q->where('status', ReportStatus::Rejected),
            ]),
        ]);
    }

    public function approve(Report $report, User $admin): Report
    {
        $reviewed = DB::transaction(function () use ($report, $admin) {
            $locked = $this->lockPending($report);

            $locked->forceFill([
                'status' => ReportStatus::Approved,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
                'rejection_reason' => null,
            ])->save();

            ReportedEntity::whereKey($locked->entity_id)->increment('verified_report_count');

            return $locked;
        });

        return $this->detail($reviewed);
    }

    public function reject(Report $report, User $admin, string $reason): Report
    {
        $reviewed = DB::transaction(function () use ($report, $admin, $reason) {
            $locked = $this->lockPending($report);

            $locked->forceFill([
                'status' => ReportStatus::Rejected,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
                'rejection_reason' => $reason,
            ])->save();

            return $locked;
        });

        return $this->detail($reviewed);
    }

    /**
     * Re-read the report with a row lock so two admins clicking at the same time
     * cannot both review it (and double-increment the count).
     */
    private function lockPending(Report $report): Report
    {
        $locked = Report::whereKey($report->getKey())->lockForUpdate()->firstOrFail();

        if ($locked->status !== ReportStatus::Pending) {
            throw ValidationException::withMessages([
                'status' => 'Laporan ini sudah diperiksa sebelumnya ('.mb_strtolower($locked->status->label()).').',
            ]);
        }

        return $locked;
    }
}
