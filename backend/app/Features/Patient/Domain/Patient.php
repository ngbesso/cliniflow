<?php

namespace App\Features\Patient\Domain;

use App\Features\Patient\Domain\Exceptions\BirthDateInFuture;
use App\Features\Patient\Domain\Exceptions\InvalidPatientName;
use DateTimeImmutable;

final readonly class Patient
{
    private function __construct(
        private PatientId $id,
        private string $lastName,
        private string $firstName,
        private DateTimeImmutable $birthDate,
        private Nam $nam,
    ) {}

    /**
     * Ouvre un nouveau dossier en appliquant les règles métier.
     */
    public static function register(
        PatientId $id,
        string $lastName,
        string $firstName,
        DateTimeImmutable $birthDate,
        Nam $nam,
        DateTimeImmutable $today,
    ): self {
        $lastName = trim($lastName);
        $firstName = trim($firstName);

        if ($lastName === '') {
            throw InvalidPatientName::emptyLastName();
        }

        if ($firstName === '') {
            throw InvalidPatientName::emptyFirstName();
        }

        if ($birthDate->format('Y-m-d') > $today->format('Y-m-d')) {
            throw new BirthDateInFuture;
        }

        return new self($id, $lastName, $firstName, $birthDate->setTime(0, 0), $nam);
    }

    /**
     * Reconstruit un dossier déjà enregistré, sans revalider les règles.
     */
    public static function reconstitute(
        PatientId $id,
        string $lastName,
        string $firstName,
        DateTimeImmutable $birthDate,
        Nam $nam,
    ): self {
        return new self($id, $lastName, $firstName, $birthDate, $nam);
    }

    public function id(): PatientId
    {
        return $this->id;
    }

    public function lastName(): string
    {
        return $this->lastName;
    }

    public function firstName(): string
    {
        return $this->firstName;
    }

    public function birthDate(): DateTimeImmutable
    {
        return $this->birthDate;
    }

    public function nam(): Nam
    {
        return $this->nam;
    }
}
