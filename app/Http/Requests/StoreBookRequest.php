<?php

namespace App\Http\Requests;

use App\Models\Book;
use App\Models\BookFile;
use App\Support\AdminViewMode;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBookRequest extends FormRequest
{
    /**
     * Maximum upload size in kilobytes (250 MB).
     */
    public const MAX_FILE_SIZE_KB = 256000;

    /**
     * Allowed manuscript and asset file extensions.
     *
     * @var list<string>
     */
    public const ALLOWED_EXTENSIONS = [
        'docx',
        'doc',
        'idml',
        'epub',
        'pdf',
        'zip',
    ];

    /**
     * Allowed MIME types corresponding to the accepted extensions.
     * Includes ZIP-based MIME types because .idml, .epub, and .docx are ZIP containers.
     *
     * @var list<string>
     */
    public const ALLOWED_MIME_TYPES = [
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/msword',
        'application/vnd.ms-word',
        'application/x-msword',
        'application/vnd.adobe.indesign-idml-package',
        'application/epub+zip',
        'application/pdf',
        'application/zip',
        'application/x-zip',
        'application/x-zip-compressed',
    ];

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $user = $this->user();
        $isPublisherFlow = AdminViewMode::usesPublisherFlow($user);
        $isEffectiveAdmin = AdminViewMode::isEffectiveAdmin($user);

        $fileRules = [
            'file',
            'max:'.self::MAX_FILE_SIZE_KB,
            'extensions:'.implode(',', self::ALLOWED_EXTENSIONS),
            'mimetypes:'.implode(',', self::ALLOWED_MIME_TYPES),
        ];

        $rules = [
            'title' => ['required', 'string', 'max:255'],
            'author' => ['required', 'string', 'max:255'],
            'manuscript' => ['required', ...$fileRules],
        ];

        if (! $isPublisherFlow) {
            return $rules;
        }

        $profileMode = $this->input('editorial_profile_mode', 'none');
        $creatingNewProfile = $profileMode === 'new';

        return array_merge($rules, [
            'isbn' => ['nullable', 'string', 'max:32'],
            'doi' => ['nullable', 'string', 'max:128'],
            'language' => ['nullable', 'string', 'max:15'],
            'service_type' => ['nullable', 'string', Rule::in(Book::SERVICE_TYPES)],
            'client_notes' => ['nullable', 'string', 'max:5000'],
            'editorial_profile_mode' => ['nullable', 'string', Rule::in(['none', 'existing', 'new'])],
            'editorial_profile_id' => [
                Rule::when($profileMode === 'existing', ['required', 'integer'], ['nullable', 'integer']),
                Rule::exists('editorial_profiles', 'id')->where(function ($query) use ($user, $isEffectiveAdmin): void {
                    if (! $isEffectiveAdmin) {
                        $query->where('user_id', $user->id);
                    }
                }),
            ],
            'new_profile' => ['nullable', 'array'],
            'new_profile.publisher_brand' => [
                Rule::when($creatingNewProfile, ['required', 'string', 'max:255'], ['nullable', 'string', 'max:255']),
            ],
            'new_profile.default_language' => ['nullable', 'string', 'max:15'],
            'new_profile.alt_text_guidelines' => ['nullable', 'string', 'max:3000'],
            'new_profile.footnotes_policy' => ['nullable', 'string', 'max:3000'],
            'new_profile.onix_publisher_code' => ['nullable', 'string', 'max:64'],
            'new_profile.typography_settings' => ['nullable', 'array'],
            'new_profile.typography_settings.font_family' => ['nullable', 'string', 'max:120'],
            'new_profile.typography_settings.base_font_size' => ['nullable', 'string', 'max:32'],
            'new_profile.typography_settings.line_height' => ['nullable', 'string', 'max:32'],
            'new_profile.custom_css' => [
                'nullable',
                'file',
                'max:2048',
                'extensions:css',
                'mimetypes:text/css,text/plain',
            ],
            'supplementary_files' => ['nullable', 'array', 'max:10'],
            'supplementary_files.*' => $fileRules,
            'supplementary_file_type' => [
                'nullable',
                'string',
                Rule::in([
                    BookFile::TYPE_IMAGE_ASSETS,
                    BookFile::TYPE_REFERENCE_DOC,
                ]),
            ],
        ]);
    }

    /**
     * Get custom validation error messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Ingresa el título del libro o manuscrito.',
            'author.required' => 'Ingresa el nombre del autor o autores.',
            'manuscript.required' => 'Debes adjuntar el archivo principal del manuscrito.',
            'manuscript.max' => 'El archivo del manuscrito no puede superar los 250 MB.',
            'manuscript.extensions' => 'Formato no permitido. Solo se aceptan archivos .docx, .doc, .idml, .epub, .pdf o .zip.',
            'manuscript.mimetypes' => 'El contenido del archivo no corresponde a un formato válido (.docx, .doc, .idml, .epub, .pdf o .zip).',
            'editorial_profile_id.required' => 'Selecciona un perfil editorial existente.',
            'editorial_profile_id.exists' => 'El perfil editorial seleccionado no es válido o no pertenece a tu cuenta.',
            'new_profile.publisher_brand.required' => 'Indica el sello o marca editorial para crear el nuevo perfil.',
            'new_profile.custom_css.extensions' => 'La hoja de estilos personalizada debe tener extensión .css.',
            'supplementary_files.*.max' => 'Cada archivo complementario no puede superar los 250 MB.',
            'supplementary_files.*.extensions' => 'Solo se aceptan archivos complementarios en formato .docx, .doc, .idml, .epub, .pdf o .zip.',
            'supplementary_files.*.mimetypes' => 'Uno de los archivos complementarios tiene un tipo MIME no permitido.',
        ];
    }

    /**
     * Get custom attribute names for validation errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'title' => 'título',
            'author' => 'autor',
            'manuscript' => 'manuscrito',
            'isbn' => 'ISBN',
            'doi' => 'DOI',
            'language' => 'idioma',
            'service_type' => 'tipo de servicio',
            'client_notes' => 'notas para el equipo editorial',
            'editorial_profile_id' => 'perfil editorial',
            'new_profile.publisher_brand' => 'sello editorial',
            'new_profile.default_language' => 'idioma predeterminado del perfil',
            'new_profile.alt_text_guidelines' => 'lineamientos de texto alternativo',
            'new_profile.footnotes_policy' => 'política de notas al pie',
            'new_profile.onix_publisher_code' => 'código ONIX de editorial',
            'new_profile.custom_css' => 'hoja de estilos CSS personalizada',
        ];
    }
}
