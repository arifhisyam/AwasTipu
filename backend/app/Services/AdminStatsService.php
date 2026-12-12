<?php

namespace App\Services;

use App\Enums\Modus;
use App\Enums\ReportStatus;
use App\Enums\RiskLevel;
use App\Models\Check;
use App\Models\Report;
use App\Models\ReportedEntity;

/** Simple numbers for the admin dashboard. */
class AdminStatsService
{
    /** @return array<string, mixed> */
    public function summary(): array
    {
        $reportsByStatus = Report::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $checksByRisk = Check::query()
            ->selectRaw('risk_level, COUNT(*) as total')
            ->groupBy('risk_level')
            ->pluck('total', 'risk_level');

        $approvedByModus = Report::approved()
            ->selectRaw('modus, COUNT(*) as total')
            ->groupBy('modus')
            ->pluck('total', 'modus');

        return [
            'reports' => [
                'pending' => (int) ($reportsByStatus[ReportStatus::Pending->value] ?? 0),
                'approved' => (int) ($reportsByStatus[ReportStatus::Approved->value] ?? 0),
                'rejected' => (int) ($reportsByStatus[ReportStatus::Rejected->value] ?? 0),
                'total' => (int) $reportsByStatus->sum(),
            ],
            'checks' => [
                'total' => (int) $checksByRisk->sum(),
                'today' => Check::where('created_at', '>=', today())->count(),
                'by_risk' => collect(RiskLevel::cases())->map(fn (RiskLevel $level) => [
                    'level' => $level->value,
                    'label' => $level->label(),
                    'total' => (int) ($checksByRisk[$level->value] ?? 0),
                ])->all(),
            ],
            'verified_entities' => ReportedEntity::where('verified_report_count', '>', 0)->count(),
            'approved_by_modus' => collect(Modus::cases())->map(fn (Modus $modus) => [
                'modus' => $modus->value,
                'label' => $modus->label(),
                'total' => (int) ($approvedByModus[$modus->value] ?? 0),
            ])->all(),
        ];
    }
}
