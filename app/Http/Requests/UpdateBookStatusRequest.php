<?php

namespace App\Http\Requests;

use App\Enums\BookStatus;
use App\Models\Book;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateBookStatusRequest extends FormRequest
{
    /**
     * Only internal OmniRead Studio admins can change production status.
     */
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::in(BookStatus::values())],
        ];
    }

    /**
     * Validate that the requested status is a legal transition from the current stage.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $book = $this->route('book');
                $target = BookStatus::tryFrom((string) $this->input('status'));

                if (! $book instanceof Book || $target === null) {
                    return;
                }

                $current = $book->statusEnum();

                if (! $current->canTransitionTo($target)) {
                    $validator->errors()->add(
                        'status',
                        "No se puede cambiar el estado de «{$current->label()}» a «{$target->label()}».",
                    );
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.required' => 'Selecciona un estado de producción.',
            'status.in' => 'El estado de producción seleccionado no es válido.',
        ];
    }
}
