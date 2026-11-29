<?php

namespace App\Http\Requests\Accounts;

use App\Enums\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StoreAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim($this->string('name')->toString()),
            'email' => strtolower(trim($this->string('email')->toString())),
        ]);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'role' => ['required', Rule::enum(Role::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Le nom est obligatoire.',
            'name.max' => 'Le nom est trop long.',
            'email.required' => 'Le courriel est obligatoire.',
            'email.email' => 'Saisissez un courriel valide.',
            'email.max' => 'Le courriel est trop long.',
            'email.unique' => 'Ce courriel est déjà utilisé.',
            'role.required' => 'Le rôle est obligatoire.',
            'role.enum' => 'Ce rôle n’existe pas.',
        ];
    }

    public function role(): Role
    {
        return Role::from($this->string('role')->toString());
    }
}
