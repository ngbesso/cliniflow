<?php

namespace App\Features\Triage\Infrastructure\Persistence;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $id
 * @property string $patient_id
 * @property int $nurse_id
 * @property int $spo2
 * @property int $heart_rate
 * @property int $respiratory_rate
 * @property int $systolic_blood_pressure
 * @property int $temperature_tenths
 * @property int $pain
 * @property string $consciousness
 * @property list<string> $symptoms
 * @property int $priority
 * @property list<string> $reasons
 * @property int|null $measured_by
 * @property CarbonImmutable|null $measured_at
 * @property string $status
 * @property int|null $validated_by
 * @property CarbonImmutable|null $validated_at
 * @property int|null $taken_in_charge_by
 * @property CarbonImmutable|null $taken_in_charge_at
 * @property CarbonImmutable $recorded_at
 */
final class TriageModel extends Model
{
    protected $table = 'triages';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'symptoms' => 'array',
            'reasons' => 'array',
            'recorded_at' => 'immutable_datetime',
            'measured_at' => 'immutable_datetime',
            'validated_at' => 'immutable_datetime',
            'taken_in_charge_at' => 'immutable_datetime',
        ];
    }
}
