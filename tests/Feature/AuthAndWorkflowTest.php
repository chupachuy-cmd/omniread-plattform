<?php

namespace Tests\Feature;

use App\Enums\BookStatus;
use App\Models\Book;
use App\Models\BookFile;
use App\Models\Deliverable;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AuthAndWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_redirects_guest_to_login_and_authenticated_user_to_projects(): void
    {
        $this->get(route('home'))->assertRedirect(route('login'));

        $user = User::factory()->authorSimple()->create();
        $this->actingAs($user)->get(route('home'))->assertRedirect(route('books.index'));
    }

    public function test_user_can_login_and_logout(): void
    {
        $admin = User::factory()->admin()->create([
            'email' => 'admin@omniread.test',
            'password' => 'secret-pass-123',
        ]);

        $this->get(route('login'))->assertOk()->assertSee('Iniciar sesión');

        $this->post(route('login.store'), [
            'email' => 'admin@omniread.test',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();

        $this->post(route('login.store'), [
            'email' => 'admin@omniread.test',
            'password' => 'secret-pass-123',
        ])->assertRedirect(route('books.index'));

        $this->assertAuthenticatedAs($admin);

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_client_registration_creates_publisher_account_and_never_allows_admin_escalation(): void
    {
        $this->get(route('register'))->assertOk()->assertSee('Crear cuenta de cliente');

        $response = $this->post(route('register.store'), [
            'name' => 'María Editorial',
            'email' => 'maria@editorial.test',
            'password' => 'claveSegura123',
            'password_confirmation' => 'claveSegura123',
            'role' => User::ROLE_ADMIN,
            'client_type' => User::CLIENT_TYPE_PUBLISHER,
            'organization_name' => 'Editorial Sur',
            'country_code' => 'mx',
        ]);

        $response->assertRedirect(route('books.index'));

        $user = User::query()->where('email', 'maria@editorial.test')->firstOrFail();

        $this->assertSame(User::ROLE_CLIENT, $user->role);
        $this->assertSame(User::CLIENT_TYPE_PUBLISHER, $user->client_type);
        $this->assertSame('Editorial Sur', $user->organization_name);
        $this->assertSame('MX', $user->country_code);
        $this->assertAuthenticatedAs($user);
    }

    public function test_books_index_isolates_client_projects_and_shows_all_to_admin(): void
    {
        $clientA = User::factory()->authorSimple()->create();
        $clientB = User::factory()->publisher()->create();
        $admin = User::factory()->admin()->create();

        $bookA = Book::factory()->for($clientA)->create([
            'title' => 'Libro Exclusivo A',
            'status' => BookStatus::Submitted->value,
        ]);
        $bookB = Book::factory()->for($clientB)->create([
            'title' => 'Catálogo Editorial B',
            'status' => BookStatus::InProduction->value,
        ]);

        $this->actingAs($clientA)
            ->get(route('books.index'))
            ->assertOk()
            ->assertSee($bookA->title)
            ->assertDontSee($bookB->title);

        $this->actingAs($admin)
            ->get(route('books.index'))
            ->assertOk()
            ->assertSee($bookA->title)
            ->assertSee($bookB->title);

        $this->actingAs($admin)
            ->get(route('books.index', ['status' => BookStatus::InProduction->value]))
            ->assertOk()
            ->assertSee($bookB->title)
            ->assertDontSee($bookA->title);
    }

    public function test_book_show_is_accessible_to_owner_and_admin_but_forbidden_to_other_clients(): void
    {
        $owner = User::factory()->authorSimple()->create();
        $other = User::factory()->authorSimple()->create();
        $admin = User::factory()->admin()->create();
        $book = Book::factory()->for($owner)->create(['title' => 'Obra Confidencial']);

        $this->actingAs($owner)
            ->get(route('books.show', $book))
            ->assertOk()
            ->assertSee('Obra Confidencial')
            ->assertDontSee('Actualizar estado de producción');

        $this->actingAs($admin)
            ->get(route('books.show', $book))
            ->assertOk()
            ->assertSee('Actualizar estado de producción')
            ->assertSee('Subir entregable final');

        $this->actingAs($other)
            ->get(route('books.show', $book))
            ->assertForbidden();
    }

    public function test_only_admin_can_update_book_status_and_upload_protected_deliverables(): void
    {
        Storage::fake('private');

        $owner = User::factory()->publisher()->create();
        $admin = User::factory()->admin()->create();
        $book = Book::factory()->for($owner)->create(['status' => BookStatus::Submitted->value]);

        $this->actingAs($owner)
            ->patch(route('books.status.update', $book), ['status' => BookStatus::InReview->value])
            ->assertForbidden();

        $this->actingAs($admin)
            ->patch(route('books.status.update', $book), ['status' => BookStatus::InReview->value])
            ->assertRedirect(route('books.show', $book));

        $this->assertSame(BookStatus::InReview->value, $book->fresh()->status);

        $epub = UploadedFile::fake()->create('final.epub', 128, 'application/epub+zip');

        $this->actingAs($owner)
            ->post(route('books.deliverables.store', $book), [
                'title' => 'Intento Cliente',
                'type' => Deliverable::TYPE_EPUB_FILE,
                'deliverable_file' => $epub,
            ])
            ->assertForbidden();

        $this->actingAs($admin)
            ->post(route('books.deliverables.store', $book), [
                'title' => 'EPUB 3 WCAG Certificado',
                'type' => Deliverable::TYPE_EPUB_FILE,
                'deliverable_file' => $epub,
            ])
            ->assertRedirect(route('books.show', $book));

        $deliverable = Deliverable::query()->firstOrFail();
        $this->assertSame($book->id, $deliverable->book_id);
        $this->assertSame('EPUB 3 WCAG Certificado', $deliverable->title);
        $this->assertFalse($deliverable->client_downloaded);
        Storage::disk('private')->assertExists($deliverable->storage_path);
    }

    public function test_source_file_download_enforces_ownership_and_scoped_book_binding(): void
    {
        Storage::fake('private');

        $owner = User::factory()->authorSimple()->create();
        $other = User::factory()->authorSimple()->create();
        $admin = User::factory()->admin()->create();

        $book = Book::factory()->for($owner)->create();
        $otherBook = Book::factory()->for($other)->create();

        $path = "books/{$book->id}/manuscript_original/source.docx";
        Storage::disk('private')->put($path, 'docx-binary');

        $bookFile = BookFile::factory()->for($book)->create([
            'original_filename' => 'manuscrito-original.docx',
            'storage_path' => $path,
        ]);

        $this->actingAs($owner)
            ->get(route('books.files.download', [$book, $bookFile]))
            ->assertOk()
            ->assertDownload('manuscrito-original.docx');

        $this->actingAs($admin)
            ->get(route('books.files.download', [$book, $bookFile]))
            ->assertOk()
            ->assertDownload('manuscrito-original.docx');

        $this->actingAs($other)
            ->get(route('books.files.download', [$book, $bookFile]))
            ->assertForbidden();

        // Scoped binding prevents downloading a file through another book's URL
        $this->actingAs($other)
            ->get(route('books.files.download', [$otherBook, $bookFile]))
            ->assertNotFound();
    }
}
