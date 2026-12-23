<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Prepare input before validation.
     */
    protected function prepareForValidation(): void
    {
        if ($this->filled('country_code')) {
            $this->merge([
                'country_code' => strtoupper(trim((string) $this->input('country_code'))),
            ]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $isPublisher = $this->input('client_type') === User::CLIENT_TYPE_PUBLISHER;

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'confirmed', Password::min(8)],
            'client_type' => [
                'required',
                'string',
                Rule::in([User::CLIENT_TYPE_AUTHOR_SIMPLE, User::CLIENT_TYPE_PUBLISHER]),
            ],
            'organization_name' => [
                Rule::when($isPublisher, ['required', 'string', 'max:255'], ['nullable', 'string', 'max:255']),
            ],
            'country_code' => ['nullable', 'string', 'size:2', 'alpha'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Ingresa tu nombre completo.',
            'email.required' => 'Ingresa tu correo electrónico.',
            'email.email' => 'Ingresa un correo electrónico válido.',
            'email.unique' => 'Ya existe una cuenta registrada con ese correo electrónico.',
            'password.required' => 'Define una contraseña de al menos 8 caracteres.',
            'password.confirmed' => 'La confirmación de contraseña no coincide.',
            'client_type.required' => 'Selecciona el tipo de cuenta.',
            'organization_name.required' => 'Indica el nombre de tu editorial o sello.',
            'country_code.size' => 'El código de país debe tener 2 letras (ISO 3166-1, ej. MX, ES).',
        ];
    }
}
