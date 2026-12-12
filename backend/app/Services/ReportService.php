<?php

namespace App\Services;

use App\Enums\EntityType;
use App\Enums\Modus;
use App\Enums\ReportStatus;
use App\Models\Report;
use App\Models\ReportedEntity;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Creates fraud reports. Every new report is PENDING and does not affect check
 * results until an admin approves it (CLAUDE.md §3), and verified_report_count
 * is never touched here.
 */
class ReportService
{
    /** Private disk; files are never publicly reachable. */
    public const DISK = 'local';

    public function __construct(private readonly EntityNormalizer $normalizer) {}

    /**
     * @param  array{entity_type: string, entity_value: string, bank_name?: ?string, modus: string, description: string}  $data
     * @param  list<UploadedFile>  $evidences
     *
     * @throws ValidationException when the value is invalid or already reported by this user
     */
    public function create(User $user, array $data, array $evidences): Report
    {
        $type = EntityType::from($data['entity_type']);
        $raw = $data['entity_value'];
        $value = $this->normalizer->normalize($type, $raw);

        if ($value === null) {
            throw ValidationException::withMessages(['entity_value' => $this->invalidValueMessage($type)]);
        }

        $storedPaths = [];

        try {
            return DB::transaction(function () use ($user, $data, $evidences, $type, $raw, $value, &$storedPaths) {
                $entity = ReportedEntity::firstOrCreate(
                    ['type' => $type, 'value_normalized' => $value],
                    [
                        'domain' => $type === EntityType::Link ? $this->normalizer->domain($raw) : null,
                        'bank_name' => $type === EntityType::Account ? ($data['bank_name'] ?? null) : null,
                    ],
                );

                if ($type === EntityType::Account && ! $entity->bank_name && ! empty($data['bank_name'])) {
                    $entity->update(['bank_name' => $data['bank_name']]);
                }

                // One person counts once: "reported by X people" must not be inflated by repeats.
                $alreadyReported = Report::where('user_id', $user->id)
                    ->where('entity_id', $entity->id)
                    ->whereIn('status', [ReportStatus::Pending, ReportStatus::Approved])
                    ->exists();

                if ($alreadyReported) {
                    throw ValidationException::withMessages([
                        'entity_value' => 'Anda sudah pernah melaporkan '.mb_strtolower($type->label()).' ini.',
                    ]);
                }

                $report = Report::create([
                    'user_id' => $user->id,
                    'entity_id' => $entity->id,
                    'modus' => Modus::from($data['modus']),
                    'description' => $data['description'],
                ]);

                foreach ($evidences as $file) {
                    $path = $file->store("evidences/{$report->id}", self::DISK);
                    if ($path === false) {
                        throw new \RuntimeException('Failed to store evidence file.');
                    }
                    $storedPaths[] = $path;
                    $report->evidences()->create(['file_path' => $path, 'mime_type' => $file->getMimeType()]);
                }

                return $report->load(['entity', 'evidences']);
            });
        } catch (Throwable $e) {
            // Database changes were rolled back; remove files that were already written.
            if ($storedPaths !== []) {
                Storage::disk(self::DISK)->delete($storedPaths);
            }

            throw $e;
        }
    }

    private function invalidValueMessage(EntityType $type): string
    {
        return match ($type) {
            EntityType::Phone => 'Nomor HP tidak valid. Contoh: 0812-3456-7890 atau +62 812 3456 7890.',
            EntityType::Account => 'Nomor rekening tidak valid. Isi 8–20 angka.',
            EntityType::Link => 'Link tidak valid. Contoh: bit.ly/abc atau https://contoh.com.',
        };
    }
}
