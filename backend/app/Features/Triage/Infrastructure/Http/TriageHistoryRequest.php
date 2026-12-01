<?php

namespace App\Features\Triage\Infrastructure\Http;

use Illuminate\Foundation\Http\FormRequest;

final class TriageHistoryRequest extends FormRequest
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
            'page' => ['sometimes', 'integer', 'min:1', 'max:100000'],
            'before' => ['sometimes', 'uuid'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'page.*' => 'Le numéro de page est invalide.',
            'before.*' => 'Le triage de référence est invalide.',
        ];
    }

    public function page(): int
    {
        return $this->integer('page', 1);
    }

    public function before(): ?string
    {
        return $this->has('before') ? $this->string('before')->toString() : null;
    }
}
