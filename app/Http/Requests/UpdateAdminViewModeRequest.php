<?php

namespace App\Http\Requests;

use App\Support\AdminViewMode;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAdminViewModeRequest extends FormRequest
{
    /**
     * Only internal OmniRead Studio admins may switch view modes.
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
            'mode' => ['required', 'string', Rule::in(AdminViewMode::MODES)],
        ];
    }
}
