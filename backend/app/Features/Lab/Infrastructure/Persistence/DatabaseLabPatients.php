<?php

namespace App\Features\Lab\Infrastructure\Persistence;

use App\Features\Lab\Application\Ports\LabPatients;
use App\Features\Patient\Domain\Exceptions\InvalidNam;
use App\Features\Patient\Domain\Nam;
use App\Features\Patient\Infrastructure\Persistence\NamFingerprint;
use Illuminate\Support\Facades\DB;

/**
 * Retrouve un dossier par l'empreinte de son NAM, comme la recherche : le
 * NAM n'est jamais comparé en clair.
 */
final readonly class DatabaseLabPatients implements LabPatients
{
    public function __construct(private NamFingerprint $fingerprint) {}

    public function idByNam(string $nam): ?string
    {
        try {
            $fingerprint = $this->fingerprint->of(Nam::fromString($nam));
        } catch (InvalidNam) {
            return null;
        }

        $id = DB::table('patients')->where('nam_fingerprint', $fingerprint)->value('id');

        return $id === null ? null : (string) $id;
    }
}
