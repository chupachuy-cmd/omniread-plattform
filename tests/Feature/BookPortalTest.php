<?php

namespace Tests\Feature;

use App\Enums\BookStatus;
use App\Models\Book;
use App\Models\BookFile;
use App\Models\Deliverable;
use App\Models\EditorialProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class BookPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_users_cannot_access_book_endpoints_or_downloads(): void
    {
        $deliverable = Deliverable::factory()->create();

        $this->getJson(route('books.create'))->assertUnauthorized();
        $this->postJson(route('books.store'), [])->assertUnauthorized();
        $this->getJson(route('deliverables.download', $deliverable))->assertUnauthorized();
    }

    public function test_author_simple_sees_simplified_upload_form_without_editorial_profile_options(): void
    {
        $author = User::factory()->authorSimple()->create();

        $response = $this->actingAs($author)->get(route('books.create'));

        $response->assertOk();
        $response->assertSee('Título del libro');
        $response->assertSee('Autor o autores');
        $response->assertSee('Seleccionar manuscrito');
        $response->assertDontSee('Perfil editorial y lineamientos');
        $response->assertDontSee('editorial_profile_mode');
    }

    public function test_publisher_sees_own_editorial_profiles_and_option_to_create_new(): void
    {
        $publisher = User::factory()->publisher()->create();
        $otherPublisher = User::factory()->publisher()->create();

        $ownProfile = EditorialProfile::factory()->for($publisher)->create([
            'publisher_brand' => 'Ediciones Aurora',
        ]);

        EditorialProfile::factory()->for($otherPublisher)->create([
            'publisher_brand' => 'Sello Privado Ajeno',
        ]);

        $response = $this->actingAs($publisher)->get(route('books.create'));

        $response->assertOk();
        $response->assertSee('Perfil editorial y lineamientos');
        $response->assertSee($ownProfile->publisher_brand);
        $response->assertSee('Crear nuevo perfil editorial');
        $response->assertDontSee('Sello Privado Ajeno');
    }

    public function test_author_simple_can_submit_manuscript_stored_in_private_disk(): void
    {
        Storage::fake('private');
        Storage::fake('public');

        $author = User::factory()->authorSimple()->create();
        $file = UploadedFile::fake()->create(
            'mi-novela.docx',
            120,
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        );

        $response = $this->actingAs($author)->post(route('books.store'), [
            'title' => 'El Faro del Sur',
            'author' => 'Lucía Méndez',
            'manuscript' => $file,
        ]);

        $book = Book::query()->firstOrFail();

        $response->assertRedirect(route('books.show', $book));
        $response->assertSessionHas('status');

        $this->assertSame($author->id, $book->user_id);
        $this->assertNull($book->editorial_profile_id);
        $this->assertSame('El Faro del Sur', $book->title);
        $this->assertSame('Lucía Méndez', $book->author);
        $this->assertSame(Book::SERVICE_EPUB_SIMPLE, $book->service_type);
        $this->assertSame(BookStatus::Submitted->value, $book->status);

        $bookFile = $book->bookFiles()->firstOrFail();
        $this->assertSame(BookFile::TYPE_MANUSCRIPT_ORIGINAL, $bookFile->file_type);
        $this->assertSame('mi-novela.docx', $bookFile->original_filename);
        $this->assertGreaterThan(0, $bookFile->file_size_bytes);

        Storage::disk('private')->assertExists($bookFile->storage_path);
        Storage::disk('public')->assertMissing($bookFile->storage_path);
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function allowedManuscriptFormatsProvider(): array
    {
        return [
            'docx' => ['obra.docx', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
            'doc' => ['obra.doc', 'application/msword'],
            'idml' => ['maqueta.idml', 'application/zip'],
            'epub' => ['borrador.epub', 'application/epub+zip'],
            'pdf' => ['referencia.pdf', 'application/pdf'],
            'zip' => ['paquete-completo.zip', 'application/zip'],
        ];
    }

    #[DataProvider('allowedManuscriptFormatsProvider')]
    public function test_all_allowed_manuscript_formats_are_accepted(string $filename, string $mimeType): void
    {
        Storage::fake('private');

        $author = User::factory()->authorSimple()->create();
        $file = UploadedFile::fake()->create($filename, 64, $mimeType);

        $response = $this->actingAs($author)->post(route('books.store'), [
            'title' => 'Prueba '.$filename,
            'author' => 'Autor de Prueba',
            'manuscript' => $file,
        ]);

        $book = Book::query()->firstOrFail();
        $response->assertRedirect(route('books.show', $book));
        $this->assertDatabaseHas('book_files', [
            'original_filename' => $filename,
            'file_type' => BookFile::TYPE_MANUSCRIPT_ORIGINAL,
        ]);
    }

    public function test_disallowed_file_extension_and_spoofed_mime_type_are_rejected(): void
    {
        Storage::fake('private');

        $author = User::factory()->authorSimple()->create();

        $phpFile = UploadedFile::fake()->create('exploit.php', 10, 'application/x-httpd-php');
        $this->actingAs($author)
            ->post(route('books.store'), [
                'title' => 'Intento PHP',
                'author' => 'Alguien',
                'manuscript' => $phpFile,
            ])
            ->assertSessionHasErrors('manuscript');

        $spoofedDocx = UploadedFile::fake()->create('disguised.docx', 10, 'text/html');
        $this->actingAs($author)
            ->post(route('books.store'), [
                'title' => 'Intento Spoof',
                'author' => 'Alguien',
                'manuscript' => $spoofedDocx,
            ])
            ->assertSessionHasErrors('manuscript');

        $this->assertDatabaseCount('books', 0);
        $this->assertDatabaseCount('book_files', 0);
    }

    public function test_manuscript_exceeding_250mb_is_rejected(): void
    {
        Storage::fake('private');

        $author = User::factory()->authorSimple()->create();
        $oversizedFile = UploadedFile::fake()->create('enorme.pdf', 256001, 'application/pdf');

        $this->actingAs($author)
            ->post(route('books.store'), [
                'title' => 'Archivo Gigante',
                'author' => 'Autor',
                'manuscript' => $oversizedFile,
            ])
            ->assertSessionHasErrors('manuscript');

        $this->assertDatabaseCount('books', 0);
    }

    public function test_manuscript_of_exactly_250mb_is_accepted(): void
    {
        Storage::fake('private');

        $author = User::factory()->authorSimple()->create();
        $limitFile = UploadedFile::fake()->create('limite.pdf', 256000, 'application/pdf');

        $this->actingAs($author)
            ->post(route('books.store'), [
                'title' => 'Archivo en el límite',
                'author' => 'Autor',
                'manuscript' => $limitFile,
            ])
            ->assertRedirect();

        $this->assertDatabaseCount('books', 1);
        $this->assertDatabaseHas('book_files', [
            'original_filename' => 'limite.pdf',
            'file_type' => BookFile::TYPE_MANUSCRIPT_ORIGINAL,
        ]);
    }

    public function test_publisher_can_link_existing_editorial_profile_and_upload_supplementary_files(): void
    {
        Storage::fake('private');

        $publisher = User::factory()->publisher()->create();
        $profile = EditorialProfile::factory()->for($publisher)->create();

        $manuscript = UploadedFile::fake()->create('tratado.idml', 200, 'application/zip');
        $imagesZip = UploadedFile::fake()->create('figuras-hd.zip', 500, 'application/zip');

        $response = $this->actingAs($publisher)->post(route('books.store'), [
            'title' => 'Tratado de Accesibilidad Digital',
            'author' => 'Dra. Sofía Herrera',
            'isbn' => '978-84-9000-123-4',
            'doi' => '10.1234/omniread.2026',
            'language' => 'es-ES',
            'service_type' => Book::SERVICE_ACADEMIC_COMPLEX,
            'editorial_profile_mode' => 'existing',
            'editorial_profile_id' => $profile->id,
            'client_notes' => 'Contiene 18 tablas complejas.',
            'manuscript' => $manuscript,
            'supplementary_file_type' => BookFile::TYPE_IMAGE_ASSETS,
            'supplementary_files' => [$imagesZip],
        ]);

        $book = Book::query()->with(['editorialProfile', 'bookFiles'])->firstOrFail();

        $response->assertRedirect(route('books.show', $book));

        $this->assertSame($profile->id, $book->editorial_profile_id);
        $this->assertSame('978-84-9000-123-4', $book->isbn);
        $this->assertSame(Book::SERVICE_ACADEMIC_COMPLEX, $book->service_type);
        $this->assertCount(2, $book->bookFiles);

        foreach ($book->bookFiles as $storedFile) {
            Storage::disk('private')->assertExists($storedFile->storage_path);
        }
    }

    public function test_publisher_cannot_link_another_publishers_editorial_profile(): void
    {
        Storage::fake('private');

        $publisher = User::factory()->publisher()->create();
        $otherPublisher = User::factory()->publisher()->create();
        $foreignProfile = EditorialProfile::factory()->for($otherPublisher)->create();

        $manuscript = UploadedFile::fake()->create('libro.epub', 50, 'application/epub+zip');

        $this->actingAs($publisher)
            ->post(route('books.store'), [
                'title' => 'Intento Cruzado',
                'author' => 'Autor',
                'editorial_profile_mode' => 'existing',
                'editorial_profile_id' => $foreignProfile->id,
                'manuscript' => $manuscript,
            ])
            ->assertSessionHasErrors('editorial_profile_id');

        $this->assertDatabaseCount('books', 0);
    }

    public function test_publisher_can_create_new_editorial_profile_during_book_submission(): void
    {
        Storage::fake('private');

        $publisher = User::factory()->publisher()->create();
        $manuscript = UploadedFile::fake()->create('coleccion-01.docx', 150, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        $customCss = UploadedFile::fake()->createWithContent('editorial.css', 'body { line-height: 1.6; }');

        $response = $this->actingAs($publisher)->post(route('books.store'), [
            'title' => 'Manual de Colección',
            'author' => 'Comité Académico',
            'service_type' => Book::SERVICE_REMEDIATION_ONLY,
            'editorial_profile_mode' => 'new',
            'new_profile' => [
                'publisher_brand' => 'Prensa Universitaria Nova',
                'default_language' => 'es-MX',
                'alt_text_guidelines' => 'Incluir descripciones extensas para diagramas.',
                'footnotes_policy' => 'Notas emergentes EPUB 3 con enlace de retorno.',
                'onix_publisher_code' => 'PUN-2026',
                'typography_settings' => [
                    'font_family' => 'Atkinson Hyperlegible, sans-serif',
                    'base_font_size' => '1.05rem',
                    'line_height' => '1.7',
                ],
                'custom_css' => $customCss,
            ],
            'manuscript' => $manuscript,
        ]);

        $profile = EditorialProfile::query()->firstOrFail();
        $book = Book::query()->firstOrFail();

        $response->assertRedirect(route('books.show', $book));

        $this->assertSame($publisher->id, $profile->user_id);
        $this->assertSame('Prensa Universitaria Nova', $profile->publisher_brand);
        $this->assertSame('Atkinson Hyperlegible, sans-serif', $profile->typography_settings['font_family']);
        $this->assertNotNull($profile->custom_css_path);
        Storage::disk('private')->assertExists($profile->custom_css_path);

        $this->assertSame($profile->id, $book->editorial_profile_id);
    }

    public function test_book_owner_can_download_deliverable_and_marks_client_downloaded(): void
    {
        Storage::fake('private');

        $owner = User::factory()->authorSimple()->create();
        $book = Book::factory()->for($owner)->create(['status' => BookStatus::ReadyForDownload->value]);
        $path = "deliverables/{$book->id}/final-accessible.epub";
        Storage::disk('private')->put($path, 'fake-epub-binary-content');

        $deliverable = Deliverable::factory()->for($book)->create([
            'title' => 'EPUB 3 Accesible Certificado',
            'type' => Deliverable::TYPE_EPUB_FILE,
            'storage_path' => $path,
            'client_downloaded' => false,
        ]);

        $response = $this->actingAs($owner)->get(route('deliverables.download', $deliverable));

        $response->assertOk();
        $response->assertDownload('epub-3-accesible-certificado.epub');
        $this->assertTrue($deliverable->fresh()->client_downloaded);
    }

    public function test_admin_can_download_any_deliverable_without_marking_client_downloaded(): void
    {
        Storage::fake('private');

        $admin = User::factory()->admin()->create();
        $client = User::factory()->publisher()->create();
        $book = Book::factory()->for($client)->create();
        $path = "deliverables/{$book->id}/reporte-wcag.pdf";
        Storage::disk('private')->put($path, 'fake-pdf-content');

        $deliverable = Deliverable::factory()->for($book)->create([
            'title' => 'Informe Auditoría WCAG',
            'type' => Deliverable::TYPE_AUDIT_PDF,
            'storage_path' => $path,
            'client_downloaded' => false,
        ]);

        $response = $this->actingAs($admin)->get(route('deliverables.download', $deliverable));

        $response->assertOk();
        $response->assertDownload('informe-auditoria-wcag.pdf');
        $this->assertFalse($deliverable->fresh()->client_downloaded);
    }

    public function test_another_client_is_forbidden_from_downloading_other_users_deliverable(): void
    {
        Storage::fake('private');

        $owner = User::factory()->authorSimple()->create();
        $intruder = User::factory()->publisher()->create();
        $book = Book::factory()->for($owner)->create();
        $path = "deliverables/{$book->id}/privado.epub";
        Storage::disk('private')->put($path, 'secret-book');

        $deliverable = Deliverable::factory()->for($book)->create([
            'storage_path' => $path,
        ]);

        $this->actingAs($intruder)
            ->get(route('deliverables.download', $deliverable))
            ->assertForbidden();

        $this->assertFalse($deliverable->fresh()->client_downloaded);
    }

    public function test_downloading_missing_private_file_returns_not_found(): void
    {
        Storage::fake('private');

        $owner = User::factory()->authorSimple()->create();
        $book = Book::factory()->for($owner)->create(['status' => BookStatus::ReadyForDownload->value]);
        $deliverable = Deliverable::factory()->for($book)->create([
            'storage_path' => 'deliverables/999/non-existent.epub',
        ]);

        $this->actingAs($owner)
            ->get(route('deliverables.download', $deliverable))
            ->assertNotFound();
    }

    public function test_book_owner_cannot_view_or_download_deliverables_before_ready_for_download(): void
    {
        Storage::fake('private');

        $owner = User::factory()->authorSimple()->create();
        $book = Book::factory()->for($owner)->create(['status' => BookStatus::InProduction->value]);
        $path = "deliverables/{$book->id}/borrador.epub";
        Storage::disk('private')->put($path, 'draft-epub-content');

        $deliverable = Deliverable::factory()->for($book)->create([
            'title' => 'Borrador no liberado',
            'storage_path' => $path,
            'client_downloaded' => false,
        ]);

        $this->actingAs($owner)
            ->get(route('books.show', $book))
            ->assertOk()
            ->assertDontSee($deliverable->title);

        $this->actingAs($owner)
            ->get(route('deliverables.download', $deliverable))
            ->assertForbidden();

        $this->assertFalse($deliverable->fresh()->client_downloaded);
    }

    /**
     * @return array<string, array{0: BookStatus}>
     */
    public static function releasedStatuses(): array
    {
        return [
            'ready for download' => [BookStatus::ReadyForDownload],
            'completed' => [BookStatus::Completed],
        ];
    }

    #[DataProvider('releasedStatuses')]
    public function test_book_owner_can_view_and_download_deliverables_when_released(BookStatus $status): void
    {
        Storage::fake('private');

        $owner = User::factory()->authorSimple()->create();
        $book = Book::factory()->for($owner)->create(['status' => $status->value]);
        $path = "deliverables/{$book->id}/liberado.epub";
        Storage::disk('private')->put($path, 'released-epub-content');

        $deliverable = Deliverable::factory()->for($book)->create([
            'title' => 'Entregable liberado',
            'storage_path' => $path,
            'client_downloaded' => false,
        ]);

        $this->actingAs($owner)
            ->get(route('books.show', $book))
            ->assertOk()
            ->assertSee($deliverable->title);

        $this->actingAs($owner)
            ->get(route('deliverables.download', $deliverable))
            ->assertOk()
            ->assertDownload('entregable-liberado.epub');

        $this->assertTrue($deliverable->fresh()->client_downloaded);
    }
}
