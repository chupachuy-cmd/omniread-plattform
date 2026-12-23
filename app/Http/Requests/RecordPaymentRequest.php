<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RecordPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'gt:0'],
            'method' => ['required', 'string', Rule::in(PaymentMethod::values())],
            'reference' => ['nullable', 'string', 'max:128'],
            'received_at' => ['required', 'date'],
            'idempotency_key' => ['required', 'string', 'max:64'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'amount.required' => 'Ingresa el monto del pago.',
            'amount.gt' => 'El monto del pago debe ser mayor que cero.',
            'method.required' => 'Selecciona el método de pago.',
            'received_at.required' => 'Indica la fecha en que se recibió el pago.',
        ];
    }
}
