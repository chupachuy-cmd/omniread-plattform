<?php

namespace App\Http\Requests;

use App\Models\Deliverable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDeliverableRequest extends FormRequest
{
    /**
     * Maximum deliverable size in kilobytes (250 MB).
     */
    public const MAX_FILE_SIZE_KB = 256000;

    /**
     * Only internal OmniRead Studio admins can upload protected deliverables.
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
        $type = (string) $this->input('type');

        $typeFileRules = match ($type) {
            Deliverable::TYPE_EPUB_FILE => [
                'extensions:epub',
                'mimetypes:application/epub+zip,application/zip,application/x-zip,application/x-zip-compressed',
            ],
            Deliverable::TYPE_AUDIT_REPORT_HTML => [
                'extensions:html,htm',
                'mimetypes:text/html,text/plain',
            ],
            Deliverable::TYPE_AUDIT_PDF => [
                'extensions:pdf',
                'mimetypes:application/pdf',
            ],
            Deliverable::TYPE_ONIX_XML => [
                'extensions:xml',
                'mimetypes:application/xml,text/xml,text/plain',
            ],
            default => [
                'extensions:epub,html,htm,pdf,xml',
            ],
        };

        return [
            'title' => ['required', 'string', 'max:255'],
            'type' => ['required', 'string', Rule::in(Deliverable::TYPES)],
            'deliverable_file' => ['required', 'file', 'max:'.self::MAX_FILE_SIZE_KB, ...$typeFileRules],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Ingresa un título descriptivo para el entregable.',
            'type.required' => 'Selecciona el tipo de entregable.',
            'type.in' => 'El tipo de entregable seleccionado no es válido.',
            'deliverable_file.required' => 'Adjunta el archivo del entregable final.',
            'deliverable_file.max' => 'El archivo entregable no puede superar los 250 MB.',
            'deliverable_file.extensions' => 'La extensión del archivo no coincide con el tipo de entregable seleccionado.',
            'deliverable_file.mimetypes' => 'El contenido del archivo no corresponde al tipo de entregable seleccionado.',
        ];
    }
}
