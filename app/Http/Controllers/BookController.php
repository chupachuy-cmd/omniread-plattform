<?php

namespace App\Http\Controllers;

use App\Enums\BookStatus;
use App\Http\Requests\StoreBookRequest;
use App\Http\Requests\StoreDeliverableRequest;
use App\Http\Requests\UpdateBookStatusRequest;
use App\Mail\BookStatusUpdated;
use App\Models\Book;
use App\Models\BookActivity;
use App\Models\BookFile;
use App\Models\Deliverable;
use App\Models\EditorialProfile;
use App\Models\User;
use App\Support\AdminViewMode;
use App\Support\BookActivityLogger;
use App\Support\MalwareScanner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class BookController extends Controller
{
    /**
     * List projects for the authenticated client or all projects for internal admins.
     */
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $isEffectiveAdmin = AdminViewMode::isEffectiveAdmin($user);
        $statusFilter = $request->string('status')->toString();
        $search = trim($request->string('q')->toString());

        $query = Book::query()
            ->with(['user:id,name,email,client_type,organization_name', 'editorialProfile:id,publisher_brand'])
            ->withCount(['bookFiles', 'deliverables'])
            ->latest();

        if (! $isEffectiveAdmin) {
            $query->whereBelongsTo($user);
        }

        if ($statusFilter !== '' && in_array($statusFilter, BookStatus::values(), true)) {
            $query->where('status', $statusFilter);
        }

        if ($search !== '') {
            $query->where(function ($builder) use ($search, $isEffectiveAdmin): void {
                $builder->where('title', 'like', "%{$search}%")
                    ->orWhere('author', 'like', "%{$search}%")
                    ->orWhere('isbn', 'like', "%{$search}%");

                if ($isEffectiveAdmin) {
                    $builder->orWhereHas('user', function ($userQuery) use ($search): void {
                        $userQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('organization_name', 'like', "%{$search}%");
                    });
                }
            });
        }

        $books = $query->paginate(12)->withQueryString();

        $summaryBase = $isEffectiveAdmin
            ? Book::query()
            : Book::query()->whereBelongsTo($user);

        $statusCounts = (clone $summaryBase)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('books.index', [
            'user' => $user,
            'isEffectiveAdmin' => $isEffectiveAdmin,
            'books' => $books,
            'statusFilter' => $statusFilter,
            'search' => $search,
            'statusLabels' => self::statusLabels(),
            'serviceTypes' => $this->serviceTypeLabels(),
            'statusCounts' => $statusCounts,
        ]);
    }

    /**
     * Show the manuscript submission form adapted to the authenticated user's profile.
     */
    public function create(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $isEffectiveAdmin = AdminViewMode::isEffectiveAdmin($user);
        $isPublisher = AdminViewMode::usesPublisherFlow($user);

        $editorialProfiles = collect();

        if ($isEffectiveAdmin) {
            $editorialProfiles = EditorialProfile::query()
                ->orderBy('publisher_brand')
                ->get();
        } elseif ($isPublisher) {
            $editorialProfiles = $user->editorialProfiles()
                ->orderBy('publisher_brand')
                ->get();
        }

        return view('books.create', [
            'user' => $user,
            'isPublisher' => $isPublisher,
            'editorialProfiles' => $editorialProfiles,
            'serviceTypes' => $this->serviceTypeLabels(),
            'allowedExtensions' => StoreBookRequest::ALLOWED_EXTENSIONS,
        ]);
    }

    /**
     * Validate and store a new book project and its private source files.
     */
    public function store(
        StoreBookRequest $request,
        BookActivityLogger $activityLogger,
        MalwareScanner $malwareScanner,
    ): RedirectResponse {
        /** @var User $user */
        $user = $request->user();
        $validated = $request->validated();
        $isPublisherFlow = AdminViewMode::usesPublisherFlow($user);

        /** @var list<string> $storedPaths */
        $storedPaths = [];

        try {
            $book = DB::transaction(function () use ($request, $user, $validated, $isPublisherFlow, $malwareScanner, &$storedPaths): Book {
                $editorialProfileId = $this->resolveEditorialProfileId(
                    $request,
                    $user,
                    $validated,
                    $isPublisherFlow,
                    $storedPaths,
                );

                $book = Book::create([
                    'user_id' => $user->id,
                    'editorial_profile_id' => $editorialProfileId,
                    'title' => $validated['title'],
                    'author' => $validated['author'],
                    'isbn' => $isPublisherFlow ? ($validated['isbn'] ?? null) : null,
                    'doi' => $isPublisherFlow ? ($validated['doi'] ?? null) : null,
                    'language' => $isPublisherFlow ? ($validated['language'] ?? 'es') : 'es',
                    'service_type' => $isPublisherFlow
                        ? ($validated['service_type'] ?? Book::SERVICE_EPUB_SIMPLE)
                        : Book::SERVICE_EPUB_SIMPLE,
                    'status' => BookStatus::Submitted->value,
                    'client_notes' => $isPublisherFlow ? ($validated['client_notes'] ?? null) : null,
                ]);

                /** @var UploadedFile $manuscript */
                $manuscript = $request->file('manuscript');
                $this->storeBookFile(
                    $book,
                    $manuscript,
                    BookFile::TYPE_MANUSCRIPT_ORIGINAL,
                    $storedPaths,
                    $malwareScanner,
                    'manuscript',
                );

                if ($isPublisherFlow && $request->hasFile('supplementary_files')) {
                    $supplementaryType = $validated['supplementary_file_type'] ?? BookFile::TYPE_IMAGE_ASSETS;

                    foreach ($request->file('supplementary_files') as $supplementaryFile) {
                        if ($supplementaryFile instanceof UploadedFile) {
                            $this->storeBookFile(
                                $book,
                                $supplementaryFile,
                                $supplementaryType,
                                $storedPaths,
                                $malwareScanner,
                                'supplementary_files',
                            );
                        }
                    }
                }

                return $book;
            });
        } catch (Throwable $exception) {
            if ($storedPaths !== []) {
                Storage::disk('private')->delete($storedPaths);
            }

            throw $exception;
        }

        $activityLogger->log($book, $user, BookActivity::ACTION_BOOK_CREATED, [
            'title' => $book->title,
        ]);

        return redirect()
            ->route('books.show', $book)
            ->with('status', sprintf(
                'Proyecto #%d ("%s") recibido correctamente. Tu manuscrito ha sido resguardado en almacenamiento privado para revisión editorial.',
                $book->id,
                $book->title,
            ));
    }

    /**
     * Show detailed project status, source files, deliverables, and admin controls.
     */
    public function show(Request $request, Book $book): View
    {
        Gate::authorize('view', $book);

        /** @var User $user */
        $user = $request->user();
        $isEffectiveAdmin = AdminViewMode::isEffectiveAdmin($user);

        $book->load([
            'user:id,name,email,client_type,organization_name,country_code',
            'editorialProfile',
            'order',
            'bookFiles' => fn ($query) => $query->latest(),
            'deliverables' => fn ($query) => $query->latest(),
        ]);

        if (! $isEffectiveAdmin && ! $book->areDeliverablesReleased()) {
            $book->setRelation('deliverables', collect());
        }

        $currentStatus = $book->statusEnum();
        $activities = $isEffectiveAdmin
            ? $book->activities()->with('user:id,name')->latest()->limit(20)->get()
            : collect();

        return view('books.show', [
            'user' => $user,
            'isEffectiveAdmin' => $isEffectiveAdmin,
            'book' => $book,
            'currentStatus' => $currentStatus,
            'availableStatuses' => $currentStatus->allowedTransitions(),
            'activities' => $activities,
            'statusLabels' => self::statusLabels(),
            'serviceTypes' => $this->serviceTypeLabels(),
            'deliverableTypes' => self::deliverableTypeLabels(),
            'fileTypeLabels' => self::fileTypeLabels(),
        ]);
    }

    /**
     * Update the production status of a book project (admin only).
     */
    public function updateStatus(
        UpdateBookStatusRequest $request,
        Book $book,
        BookActivityLogger $activityLogger,
    ): RedirectResponse {
        $target = BookStatus::from($request->validated('status'));
        $previous = $book->statusEnum();

        $book->update(['status' => $target->value]);

        $activityLogger->log($book, $request->user(), BookActivity::ACTION_STATUS_CHANGED, [
            'from' => $previous->value,
            'to' => $target->value,
        ]);

        $book->loadMissing('user');

        try {
            Mail::to($book->user->email)->send(new BookStatusUpdated($book, $previous, $target));
        } catch (Throwable $exception) {
            report($exception);
        }

        return redirect()
            ->route('books.show', $book)
            ->with('status', "Estado del proyecto actualizado a «{$target->label()}».");
    }

    /**
     * Upload a new protected final deliverable for a book project (admin only).
     */
    public function storeDeliverable(
        StoreDeliverableRequest $request,
        Book $book,
        BookActivityLogger $activityLogger,
        MalwareScanner $malwareScanner,
    ): RedirectResponse {
        $validated = $request->validated();

        /** @var UploadedFile $file */
        $file = $request->file('deliverable_file');

        if (! $malwareScanner->scan($file)) {
            throw ValidationException::withMessages([
                'deliverable_file' => 'El archivo no pasó el análisis de seguridad. Contacta al equipo de OmniRead Studio.',
            ]);
        }

        $extension = strtolower($file->getClientOriginalExtension());
        $safeFilename = Str::uuid()->toString().($extension !== '' ? '.'.$extension : '');
        $directory = "deliverables/{$book->id}/{$validated['type']}";

        $storagePath = Storage::disk('private')->putFileAs($directory, $file, $safeFilename);

        if ($storagePath === false) {
            throw new \RuntimeException('No fue posible guardar el entregable en el disco privado.');
        }

        try {
            $deliverable = $book->deliverables()->create([
                'title' => $validated['title'],
                'type' => $validated['type'],
                'storage_path' => $storagePath,
                'client_downloaded' => false,
            ]);
        } catch (Throwable $exception) {
            Storage::disk('private')->delete($storagePath);

            throw $exception;
        }

        $activityLogger->log($book, $request->user(), BookActivity::ACTION_DELIVERABLE_UPLOADED, [
            'deliverable_id' => $deliverable->id,
            'title' => $deliverable->title,
            'type' => $deliverable->type,
        ]);

        return redirect()
            ->route('books.show', $book)
            ->with('status', "Entregable «{$deliverable->title}» cargado en almacenamiento privado.");
    }

    /**
     * Securely download an uploaded source file from the private disk.
     */
    public function downloadSourceFile(
        Request $request,
        Book $book,
        BookFile $bookFile,
        BookActivityLogger $activityLogger,
    ): StreamedResponse {
        Gate::authorize('view', $book);

        $disk = Storage::disk('private');

        if (! $disk->exists($bookFile->storage_path)) {
            abort(404, 'El archivo fuente solicitado no se encuentra disponible.');
        }

        $activityLogger->log($book, $request->user(), BookActivity::ACTION_SOURCE_FILE_DOWNLOADED, [
            'book_file_id' => $bookFile->id,
            'original_filename' => $bookFile->original_filename,
        ]);

        return $disk->download($bookFile->storage_path, $bookFile->original_filename);
    }

    /**
     * Securely download a protected final deliverable from the private disk.
     */
    public function downloadDeliverable(
        Request $request,
        Deliverable $deliverable,
        BookActivityLogger $activityLogger,
    ): StreamedResponse {
        Gate::authorize('download', $deliverable);

        $disk = Storage::disk('private');

        if (! $disk->exists($deliverable->storage_path)) {
            abort(404, 'El archivo entregable solicitado no se encuentra disponible.');
        }

        /** @var User $user */
        $user = $request->user();

        if (! $user->isAdmin() && ! $deliverable->client_downloaded) {
            $deliverable->update(['client_downloaded' => true]);
        }

        $deliverable->loadMissing('book');

        if ($deliverable->book !== null) {
            $activityLogger->log($deliverable->book, $user, BookActivity::ACTION_DELIVERABLE_DOWNLOADED, [
                'deliverable_id' => $deliverable->id,
                'title' => $deliverable->title,
                'role' => $user->isAdmin() ? 'admin' : 'client',
            ]);
        }

        $extension = pathinfo($deliverable->storage_path, PATHINFO_EXTENSION);
        $safeBaseName = Str::slug($deliverable->title) ?: 'deliverable-'.$deliverable->id;
        $downloadFilename = $extension !== '' ? $safeBaseName.'.'.$extension : $safeBaseName;

        return $disk->download($deliverable->storage_path, $downloadFilename);
    }

    /**
     * Resolve or create the EditorialProfile ID for publisher submissions.
     *
     * @param  array<string, mixed>  $validated
     * @param  list<string>  $storedPaths
     */
    private function resolveEditorialProfileId(
        StoreBookRequest $request,
        User $user,
        array $validated,
        bool $isPublisherFlow,
        array &$storedPaths,
    ): ?int {
        if (! $isPublisherFlow) {
            return null;
        }

        $mode = $validated['editorial_profile_mode'] ?? 'none';

        if ($mode === 'existing') {
            return isset($validated['editorial_profile_id'])
                ? (int) $validated['editorial_profile_id']
                : null;
        }

        if ($mode !== 'new') {
            return null;
        }

        $newProfileData = $validated['new_profile'] ?? [];
        $customCssPath = null;

        if ($request->hasFile('new_profile.custom_css')) {
            /** @var UploadedFile $cssFile */
            $cssFile = $request->file('new_profile.custom_css');
            $cssFilename = Str::uuid()->toString().'.css';
            $customCssPath = Storage::disk('private')->putFileAs(
                "editorial-profiles/{$user->id}/css",
                $cssFile,
                $cssFilename,
            );

            if ($customCssPath === false) {
                throw new \RuntimeException('No fue posible guardar la hoja de estilos CSS en el disco privado.');
            }

            $storedPaths[] = $customCssPath;
        }

        $typography = array_filter(
            $newProfileData['typography_settings'] ?? [],
            static fn (mixed $value): bool => $value !== null && $value !== '',
        );

        $profile = EditorialProfile::create([
            'user_id' => $user->id,
            'publisher_brand' => $newProfileData['publisher_brand'],
            'default_language' => $newProfileData['default_language'] ?? ($validated['language'] ?? 'es'),
            'alt_text_guidelines' => $newProfileData['alt_text_guidelines'] ?? null,
            'footnotes_policy' => $newProfileData['footnotes_policy'] ?? null,
            'custom_css_path' => $customCssPath,
            'typography_settings' => $typography !== [] ? $typography : null,
            'onix_publisher_code' => $newProfileData['onix_publisher_code'] ?? null,
        ]);

        return $profile->id;
    }

    /**
     * Persist an uploaded file onto the private disk and record it in book_files.
     *
     * @param  list<string>  $storedPaths
     */
    private function storeBookFile(
        Book $book,
        UploadedFile $file,
        string $fileType,
        array &$storedPaths,
        MalwareScanner $malwareScanner,
        string $errorField,
    ): BookFile {
        if (! $malwareScanner->scan($file)) {
            throw ValidationException::withMessages([
                $errorField => 'El archivo no pasó el análisis de seguridad. Contacta al equipo de OmniRead Studio.',
            ]);
        }

        $extension = strtolower($file->getClientOriginalExtension());
        $safeFilename = Str::uuid()->toString().($extension !== '' ? '.'.$extension : '');
        $directory = "books/{$book->id}/{$fileType}";

        $storagePath = Storage::disk('private')->putFileAs($directory, $file, $safeFilename);

        if ($storagePath === false) {
            throw new \RuntimeException('No fue posible almacenar el archivo en el disco privado.');
        }

        $storedPaths[] = $storagePath;

        return $book->bookFiles()->create([
            'file_type' => $fileType,
            'original_filename' => $file->getClientOriginalName(),
            'storage_path' => $storagePath,
            'file_size_bytes' => $file->getSize() ?: 0,
        ]);
    }

    /**
     * Human-readable labels for available EPUB 3 accessibility services.
     *
     * @return array<string, array{label: string, description: string}>
     */
    private function serviceTypeLabels(): array
    {
        return [
            Book::SERVICE_EPUB_SIMPLE => [
                'label' => 'EPUB 3 Accesible Estándar',
                'description' => 'Conversión semántica WCAG 2.1 AA y metadatos EAA para narrativa y ensayo general.',
            ],
            Book::SERVICE_ACADEMIC_COMPLEX => [
                'label' => 'Académico / Maquetación Compleja',
                'description' => 'Tablas extensas, notas cruzadas, MathML, figuras con descripciones largas y citas.',
            ],
            Book::SERVICE_REMEDIATION_ONLY => [
                'label' => 'Remediación de EPUB Existente',
                'description' => 'Corrección de accesibilidad, orden de lectura, ARIA roles y navegación sobre un EPUB previo.',
            ],
            Book::SERVICE_AUDIT_REPORT => [
                'label' => 'Auditoría e Informe de Cumplimiento',
                'description' => 'Evaluación manual y técnica WCAG 2.1 AA / European Accessibility Act con reporte detallado.',
            ],
        ];
    }

    /**
     * Human-readable workflow status labels and badge styles.
     *
     * @return array<string, array{label: string, badge: string}>
     */
    public static function statusLabels(): array
    {
        return BookStatus::options();
    }

    /**
     * Human-readable labels for deliverable types.
     *
     * @return array<string, string>
     */
    public static function deliverableTypeLabels(): array
    {
        return [
            Deliverable::TYPE_EPUB_FILE => 'Archivo EPUB 3 (.epub)',
            Deliverable::TYPE_AUDIT_REPORT_HTML => 'Informe de auditoría HTML (.html)',
            Deliverable::TYPE_AUDIT_PDF => 'Informe de auditoría PDF (.pdf)',
            Deliverable::TYPE_ONIX_XML => 'Metadatos ONIX XML (.xml)',
        ];
    }

    /**
     * Human-readable labels for source file types.
     *
     * @return array<string, string>
     */
    public static function fileTypeLabels(): array
    {
        return [
            BookFile::TYPE_MANUSCRIPT_ORIGINAL => 'Manuscrito original',
            BookFile::TYPE_IMAGE_ASSETS => 'Recursos gráficos / imágenes',
            BookFile::TYPE_REFERENCE_DOC => 'Documento de referencia',
        ];
    }
}
