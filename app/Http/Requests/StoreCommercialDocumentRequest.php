<?php

namespace App\Http\Requests;

use App\Enums\DocumentType;
use App\Models\Order;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCommercialDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $order = $this->route('order');

        if ($user === null || ! $order instanceof Order) {
            return false;
        }

        return $user->isAdmin() || $order->user_id === $user->id;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', 'string', Rule::in(DocumentType::inboundValues())],
            'file' => [
                'required',
                'file',
                'max:256000',
                'extensions:pdf,jpg,jpeg,png,doc,docx,xls,xlsx,xml,zip',
            ],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'type.required' => 'Selecciona el tipo de documento.',
            'file.required' => 'Adjunta el documento.',
            'file.max' => 'El documento no puede superar los 250 MB.',
            'file.extensions' => 'Solo se aceptan PDF, imágenes, Word, Excel, XML o ZIP.',
        ];
    }
}
