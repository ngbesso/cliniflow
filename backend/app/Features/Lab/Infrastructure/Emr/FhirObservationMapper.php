<?php

namespace App\Features\Lab\Infrastructure\Emr;

use App\Features\Lab\Domain\Exceptions\InvalidLabResult;
use App\Features\Lab\Domain\LabResult;
use App\Features\Lab\Domain\ReferenceRange;
use DateTimeImmutable;
use Exception;

/**
 * Traduit une ressource FHIR Observation en résultat du Domaine. Seul ce
 * fichier connaît le format FHIR.
 */
final class FhirObservationMapper
{
    /** Système de l'identifiant qui porte le NAM du patient. */
    public const string NAM_SYSTEM = 'urn:cliniflow:nam';

    private const string LOINC_SYSTEM = 'http://loinc.org';

    /** Statuts FHIR d'un résultat définitif, éventuellement corrigé. */
    private const array FINAL_STATUSES = ['final', 'amended', 'corrected'];

    /**
     * @param  array<mixed>  $resource
     * @return LabResult|null null pour un résultat pas encore définitif (préliminaire, annulé…)
     *
     * @throws InvalidFhirObservation
     */
    public function toLabResult(array $resource): ?LabResult
    {
        if (($resource['resourceType'] ?? null) !== 'Observation') {
            throw new InvalidFhirObservation('Ce n\'est pas une Observation.');
        }

        if (! in_array($resource['status'] ?? null, self::FINAL_STATUSES, true)) {
            return null;
        }

        $quantity = $resource['valueQuantity'] ?? null;
        if (! is_array($quantity) || ! is_int($quantity['value'] ?? null) && ! is_float($quantity['value'] ?? null)) {
            throw new InvalidFhirObservation('Valeur numérique absente (valueQuantity.value).');
        }

        try {
            return LabResult::fromEmr(
                externalId: $this->string($resource, 'id'),
                patientNam: $this->nam($resource),
                code: $this->loincCode($resource),
                label: $this->label($resource),
                value: (float) $quantity['value'],
                unit: is_string($quantity['unit'] ?? null) ? $quantity['unit'] : '',
                referenceRange: $this->referenceRange($resource),
                observedAt: $this->date($resource['effectiveDateTime'] ?? null),
            );
        } catch (InvalidLabResult $error) {
            throw new InvalidFhirObservation($error->getMessage(), previous: $error);
        }
    }

    /**
     * @param  array<mixed>  $resource
     */
    private function nam(array $resource): string
    {
        $identifier = $resource['subject']['identifier'] ?? null;

        if (! is_array($identifier) || ($identifier['system'] ?? null) !== self::NAM_SYSTEM) {
            throw new InvalidFhirObservation('Patient sans NAM (subject.identifier).');
        }

        return $this->string($identifier, 'value');
    }

    /**
     * @param  array<mixed>  $resource
     */
    private function loincCode(array $resource): string
    {
        foreach ($this->codings($resource) as $coding) {
            if (($coding['system'] ?? null) === self::LOINC_SYSTEM && is_string($coding['code'] ?? null)) {
                return $coding['code'];
            }
        }

        throw new InvalidFhirObservation('Analyse sans code LOINC (code.coding).');
    }

    /**
     * @param  array<mixed>  $resource
     */
    private function label(array $resource): string
    {
        if (is_string($resource['code']['text'] ?? null)) {
            return $resource['code']['text'];
        }

        foreach ($this->codings($resource) as $coding) {
            if (is_string($coding['display'] ?? null)) {
                return $coding['display'];
            }
        }

        throw new InvalidFhirObservation('Analyse sans libellé (code.text).');
    }

    /**
     * @param  array<mixed>  $resource
     * @return list<array<mixed>>
     */
    private function codings(array $resource): array
    {
        $codings = $resource['code']['coding'] ?? [];

        return is_array($codings) ? array_values(array_filter($codings, is_array(...))) : [];
    }

    /**
     * Seul le premier intervalle compte : c'est celui du laboratoire.
     *
     * @param  array<mixed>  $resource
     */
    private function referenceRange(array $resource): ReferenceRange
    {
        $range = $resource['referenceRange'][0] ?? null;

        if (! is_array($range)) {
            return ReferenceRange::none();
        }

        return ReferenceRange::between($this->bound($range, 'low'), $this->bound($range, 'high'));
    }

    /**
     * @param  array<mixed>  $range
     */
    private function bound(array $range, string $key): ?float
    {
        $value = $range[$key]['value'] ?? null;

        return is_int($value) || is_float($value) ? (float) $value : null;
    }

    private function date(mixed $value): DateTimeImmutable
    {
        if (! is_string($value) || $value === '') {
            throw new InvalidFhirObservation('Date de prélèvement absente (effectiveDateTime).');
        }

        try {
            return new DateTimeImmutable($value);
        } catch (Exception $error) {
            throw new InvalidFhirObservation('Date de prélèvement illisible (effectiveDateTime).', previous: $error);
        }
    }

    /**
     * @param  array<mixed>  $data
     */
    private function string(array $data, string $key): string
    {
        $value = $data[$key] ?? null;

        if (! is_string($value) || trim($value) === '') {
            throw new InvalidFhirObservation("Champ « {$key} » absent.");
        }

        return $value;
    }
}
