<?php

namespace App\Features\Triage\Infrastructure\Http;

use App\Features\Triage\Application\RecordTriage\RecordTriageInput;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Vérifie la présence et le type des champs. Les plages acceptées et la
 * grille de priorité restent dans le Domaine.
 */
final class RecordTriageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'spo2' => ['required', 'integer'],
            'heartRate' => ['required', 'integer'],
            'respiratoryRate' => ['required', 'integer'],
            'systolicBloodPressure' => ['required', 'integer'],
            'temperature' => ['required', 'numeric'],
            'pain' => ['required', 'integer'],
            'consciousness' => ['required', 'string'],
            'symptoms' => ['present', 'array'],
            'symptoms.*' => ['string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'spo2.required' => 'La SpO2 est obligatoire.',
            'heartRate.required' => 'La fréquence cardiaque est obligatoire.',
            'respiratoryRate.required' => 'La fréquence respiratoire est obligatoire.',
            'systolicBloodPressure.required' => 'La tension systolique est obligatoire.',
            'temperature.required' => 'La température est obligatoire.',
            'pain.required' => 'La douleur est obligatoire.',
            'consciousness.required' => 'Le niveau de conscience est obligatoire.',
            'symptoms.present' => 'La liste des symptômes est obligatoire (vide si aucun).',
            '*.integer' => 'Saisissez un nombre entier.',
            'temperature.numeric' => 'Saisissez une température, par exemple 37,2.',
            'symptoms.array' => 'La liste des symptômes est invalide.',
            'symptoms.*.string' => 'Symptôme invalide.',
        ];
    }

    public function toInput(string $patientId, int $nurseId): RecordTriageInput
    {
        /** @var list<string> $symptoms */
        $symptoms = array_values($this->array('symptoms'));

        return new RecordTriageInput(
            patientId: $patientId,
            nurseId: $nurseId,
            spo2: $this->integer('spo2'),
            heartRate: $this->integer('heartRate'),
            respiratoryRate: $this->integer('respiratoryRate'),
            systolicBloodPressure: $this->integer('systolicBloodPressure'),
            temperature: $this->float('temperature'),
            pain: $this->integer('pain'),
            consciousness: $this->string('consciousness')->toString(),
            symptoms: $symptoms,
        );
    }
}
