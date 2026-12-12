<?php

namespace App\Services;

use App\Enums\CheckSource;
use App\Enums\RiskLevel;
use App\Models\ReportedEntity;
use App\Services\Ai\AiAnalysis;
use Illuminate\Support\Collection;

/**
 * Decides the final risk level and writes the explanation shown to the user.
 *
 * Rules (CLAUDE.md §3–4):
 *   - A match with an APPROVED report → always HIGH. The AI can add an explanation
 *     but can never lower it (source "both", or "database" if the AI is unavailable).
 *   - No match + AI answer → the AI's pattern-based level (source "ai").
 *   - No match + no AI → LOW with a "not reported does not mean safe" warning and
 *     a notice that AI analysis is unavailable (source "database").
 */
class RiskScorer
{
    private const MAX_ADVICE = 6;

    /**
     * @param  Collection<int, ReportedEntity>  $matches  entities with approved reports;
     *                                                    each must have `approved_reports_count` loaded
     * @param  bool  $foundAnyEntity  whether the message contained any phone/account/link
     * @param  AiAnalysis|null  $ai  validated AI result, or null when unavailable
     */
    public function assess(Collection $matches, bool $foundAnyEntity, ?AiAnalysis $ai = null): RiskAssessment
    {
        $verified = $matches->isNotEmpty();

        [$level, $source] = match (true) {
            $verified => [RiskLevel::High, $ai ? CheckSource::Both : CheckSource::Database],
            $ai !== null => [$ai->level, CheckSource::Ai],
            default => [RiskLevel::Low, CheckSource::Database],
        };

        $reasons = $matches->map(fn (ReportedEntity $entity) => $this->matchReason($entity))->values()->all();

        if (! $verified && $foundAnyEntity) {
            $reasons[] = 'Nomor HP, rekening, atau link di pesan ini belum pernah dilaporkan dan diverifikasi admin.';
        } elseif (! $verified && $ai === null) {
            $reasons[] = 'Kami tidak menemukan nomor HP, nomor rekening, atau link di pesan ini.';
        }

        if ($ai !== null) {
            $reasons[] = 'Hasil analisis pola pesan: '.$ai->explanation;
        }

        if (! $verified && $level === RiskLevel::Low) {
            $reasons[] = 'Belum pernah dilaporkan bukan berarti pasti aman. Tetap waspada, terutama jika diminta transfer uang atau kode OTP.';
        }

        if ($ai === null) {
            $reasons[] = 'Analisis AI sedang tidak tersedia, jadi hasil ini hanya berdasarkan database laporan terverifikasi.';
        }

        return new RiskAssessment(
            $level,
            $source,
            $reasons,
            $this->combinedAdvice($level, $verified, $ai),
            $ai?->signals ?? [],
            $ai !== null,
        );
    }

    /** @return list<string> */
    public function advice(RiskLevel $level): array
    {
        return match ($level) {
            RiskLevel::High => [
                'Jangan transfer uang ke nomor atau rekening ini.',
                'Jangan beri kode OTP, PIN, atau kata sandi ke siapa pun.',
                'Jangan klik link di pesan ini.',
                'Blokir nomor pengirim dan laporkan pesan ini.',
                'Jika sudah terlanjur transfer, segera hubungi bank Anda.',
            ],
            RiskLevel::Medium => [
                'Jangan transfer uang dulu sebelum yakin.',
                'Jangan beri kode OTP, PIN, atau kata sandi ke siapa pun.',
                'Pastikan kebenarannya lewat kontak resmi (aplikasi atau situs resmi bank/toko).',
            ],
            RiskLevel::Low => [
                'Tetap jangan beri kode OTP, PIN, atau kata sandi ke siapa pun.',
                'Jika diminta transfer, pastikan dulu lewat kontak resmi (aplikasi atau situs resmi bank/toko).',
                'Jika ragu, tanyakan ke keluarga atau orang yang Anda percaya.',
            ],
        };
    }

    /** @return list<string> */
    private function combinedAdvice(RiskLevel $level, bool $verified, ?AiAnalysis $ai): array
    {
        $base = $this->advice($level);
        $aiAdvice = $ai?->advice ?? [];

        // Verified database facts lead; otherwise the AI's tailored advice comes first.
        $merged = $verified ? [...$base, ...$aiAdvice] : [...$aiAdvice, ...$base];

        return array_slice(array_values(array_unique($merged)), 0, self::MAX_ADVICE);
    }

    private function matchReason(ReportedEntity $entity): string
    {
        $what = $entity->type->label().' '.$entity->type->display($entity->value_normalized);

        if ($entity->bank_name) {
            $what .= ' ('.$entity->bank_name.')';
        }

        return sprintf(
            '%s sudah dilaporkan %d orang dan diverifikasi admin.',
            $what,
            $entity->approved_reports_count,
        );
    }
}
