<?php

namespace App\Features\Lab\Infrastructure\Persistence;

use App\Features\Lab\Application\ImportLabResults\StoreOutcome;
use App\Features\Lab\Application\Ports\LabResultRepository;
use App\Features\Lab\Domain\LabResult;
use App\Features\Shared\Application\Clock;
use App\Features\Shared\Domain\Uuid;
use DateTimeZone;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

final readonly class DatabaseLabResultRepository implements LabResultRepository
{
    public function __construct(private Clock $clock) {}

    public function store(LabResult $result, string $patientId): StoreOutcome
    {
        $values = $this->columns($result, $patientId);
        $now = $this->clock->now();

        $existing = DB::table('lab_results')->where('external_id', $result->externalId)->first();

        if ($existing === null) {
            try {
                DB::table('lab_results')->insert([
                    'id' => Uuid::v4(),
                    'external_id' => $result->externalId,
                    ...$values,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                return StoreOutcome::Created;
            } catch (UniqueConstraintViolationException) {
                // Un import simultané vient de l'ajouter : on le traite comme
                // un résultat déjà connu.
                $existing = DB::table('lab_results')->where('external_id', $result->externalId)->first();
            }
        }

        if ($existing !== null && $this->isSame($existing, $values)) {
            return StoreOutcome::Unchanged;
        }

        DB::table('lab_results')
            ->where('external_id', $result->externalId)
            ->update([...$values, 'updated_at' => $now]);

        return StoreOutcome::Updated;
    }

    /**
     * @return array<string, string|null>
     */
    private function columns(LabResult $result, string $patientId): array
    {
        return [
            'patient_id' => $patientId,
            'code' => $result->code,
            'label' => $result->label,
            'value' => $this->decimal($result->value),
            'unit' => $result->unit,
            'reference_low' => $this->decimal($result->referenceRange->low),
            'reference_high' => $this->decimal($result->referenceRange->high),
            'observed_at' => $result->observedAt->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * Compare valeur par valeur, sous la forme où la base les stocke.
     *
     * @param  array<string, string|null>  $values
     */
    private function isSame(object $row, array $values): bool
    {
        foreach ($values as $column => $value) {
            $stored = $row->{$column};
            $stored = $stored === null ? null : (string) $stored;

            if (in_array($column, ['value', 'reference_low', 'reference_high'], true)) {
                $stored = $stored === null ? null : $this->decimal((float) $stored);
            }

            if ($column === 'observed_at' && $stored !== null) {
                $stored = substr($stored, 0, 19);
            }

            if ($stored !== $value) {
                return false;
            }
        }

        return true;
    }

    /** Même écriture que la colonne decimal(14, 4). */
    private function decimal(?float $value): ?string
    {
        return $value === null ? null : number_format($value, 4, '.', '');
    }
}
