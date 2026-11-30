<?php

namespace App\Features\Patient\Infrastructure\Persistence;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $id
 * @property string $last_name
 * @property string $first_name
 * @property string $search_name
 * @property CarbonImmutable $birth_date
 * @property string $nam_encrypted
 * @property string $nam_fingerprint
 */
final class PatientModel extends Model
{
    use HasUuids;

    protected $table = 'patients';

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'birth_date' => 'immutable_date',
            'nam_encrypted' => 'encrypted',
        ];
    }
}
