<?php

namespace App\Features\Patient\Infrastructure\Http;

use App\Features\Patient\Application\RegisterPatient\RegisterPatientInput;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Vérifie seulement la présence des champs. Les règles métier (format du
 * NAM, date de naissance) restent dans le Domaine.
 */
final class RegisterPatientRequest extends FormRequest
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
            'lastName' => ['required', 'string', 'max:100'],
            'firstName' => ['required', 'string', 'max:100'],
            'birthDate' => ['required', 'string'],
            'nam' => ['required', 'string', 'max:20'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'lastName.required' => 'Le nom est obligatoire.',
            'firstName.required' => 'Le prénom est obligatoire.',
            'birthDate.required' => 'La date de naissance est obligatoire.',
            'nam.required' => 'Le NAM est obligatoire.',
            '*.string' => 'Ce champ doit être un texte.',
            '*.max' => 'Ce champ est trop long.',
        ];
    }

    public function toInput(): RegisterPatientInput
    {
        return new RegisterPatientInput(
            lastName: $this->string('lastName')->toString(),
            firstName: $this->string('firstName')->toString(),
            birthDate: $this->string('birthDate')->toString(),
            nam: $this->string('nam')->toString(),
        );
    }
}
