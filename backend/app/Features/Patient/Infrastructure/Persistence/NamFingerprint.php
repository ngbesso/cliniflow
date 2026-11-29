<?php

namespace App\Features\Patient\Infrastructure\Persistence;

use App\Features\Patient\Domain\Nam;

/**
 * Empreinte HMAC du NAM : toujours la même pour un même NAM, ce qui permet
 * de le retrouver et d'imposer l'unicité sans le stocker en clair. La clé
 * secrète empêche de retrouver un NAM en essayant toutes les combinaisons.
 */
final readonly class NamFingerprint
{
    public function __construct(private string $key) {}

    public function of(Nam $nam): string
    {
        return hash_hmac('sha256', $nam->value(), $this->key);
    }
}
