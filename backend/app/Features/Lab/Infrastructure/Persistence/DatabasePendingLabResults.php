<?php

namespace App\Features\Lab\Infrastructure\Persistence;

use App\Features\Lab\Application\PendingLabResults\PendingLabResult;
use App\Features\Lab\Application\PendingLabResults\PendingLabResultList;
use App\Features\Lab\Application\Ports\PendingLabResults;
use App\Features\Lab\Domain\LabResult;
use App\Features\Lab\Domain\ReferenceRange;
use App\Features\Shared\Application\Clock;
use App\Features\Shared\Domain\Uuid;
use Carbon\CarbonImmutable;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Contracts\Encryption\Encrypter;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use stdClass;

final readonly class DatabasePendingLabResults implements PendingLabResults
{
    private const string TABLE = 'pending_lab_results';

    public function __construct(
        private Clock $clock,
        private Encrypter $encrypter,
    ) {}

    public function setAside(LabResult $result): void
    {
        $now = $this->clock->now();
        $values = [
            'nam_encrypted' => $this->encrypter->encryptString($result->patientNam),
            'code' => $result->code,
            'label' => $result->label,
            'value' => $this->decimal($result->value),
            'unit' => $result->unit,
            'reference_low' => $this->decimal($result->referenceRange->low),
            'reference_high' => $this->decimal($result->referenceRange->high),
            'observed_at' => $result->observedAt->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s'),
            'updated_at' => $now,
        ];

        $updated = DB::table(self::TABLE)->where('external_id', $result->externalId)->update($values);

        if ($updated > 0) {
            return;
        }

        try {
            DB::table(self::TABLE)->insert([
                'id' => Uuid::v4(),
                'external_id' => $result->externalId,
                ...$values,
                'created_at' => $now,
            ]);
        } catch (UniqueConstraintViolationException) {
            // Un import simultané vient de le mettre de côté.
            DB::table(self::TABLE)->where('external_id', $result->externalId)->update($values);
        }
    }

    public function all(): array
    {
        return array_values($this->ordered()->get()->map($this->toPending(...))->all());
    }

    public function latest(int $limit): PendingLabResultList
    {
        return new PendingLabResultList(
            array_values($this->ordered()->limit($limit)->get()->map($this->toPending(...))->all()),
            DB::table(self::TABLE)->count(),
        );
    }

    public function remove(string $externalId): void
    {
        DB::table(self::TABLE)->where('external_id', $externalId)->delete();
    }

    private function ordered(): Builder
    {
        return DB::table(self::TABLE)->orderByDesc('observed_at')->orderBy('external_id');
    }

    private function toPending(stdClass $row): PendingLabResult
    {
        return new PendingLabResult(
            id: (string) $row->id,
            result: LabResult::fromEmr(
                (string) $row->external_id,
                $this->encrypter->decryptString((string) $row->nam_encrypted),
                (string) $row->code,
                (string) $row->label,
                (float) $row->value,
                (string) $row->unit,
                ReferenceRange::between(
                    $row->reference_low === null ? null : (float) $row->reference_low,
                    $row->reference_high === null ? null : (float) $row->reference_high,
                ),
                $this->utc((string) $row->observed_at),
            ),
            receivedAt: $this->utc((string) $row->created_at),
        );
    }

    private function utc(string $value): DateTimeImmutable
    {
        return CarbonImmutable::parse($value, 'UTC')->toDateTimeImmutable();
    }

    /** Même écriture que la colonne decimal(14, 4). */
    private function decimal(?float $value): ?string
    {
        return $value === null ? null : number_format($value, 4, '.', '');
    }
}
