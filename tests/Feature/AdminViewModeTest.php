<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\EditorialProfile;
use App\Models\User;
use App\Support\AdminViewMode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminViewModeTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_clients_cannot_switch_admin_view_mode(): void
    {
        $author = User::factory()->authorSimple()->create();
        $publisher = User::factory()->publisher()->create();

        $this->actingAs($author)
            ->post(route('admin.view-mode.update'), ['mode' => AdminViewMode::MODE_PUBLISHER])
            ->assertForbidden();

        $this->actingAs($publisher)
            ->post(route('admin.view-mode.update'), ['mode' => AdminViewMode::MODE_ADMIN])
            ->assertForbidden();
    }

    public function test_admin_can_switch_to_author_simple_view_and_submit_express_manuscript(): void
    {
        Storage::fake('private');

        $admin = User::factory()->admin()->create();
        $client = User::factory()->publisher()->create();
        $clientBook = Book::factory()->for($client)->create(['title' => 'Libro de Tercero']);

        $this->actingAs($admin)
            ->post(route('admin.view-mode.update'), ['mode' => AdminViewMode::MODE_AUTHOR_SIMPLE])
            ->assertRedirect();

        $this->actingAs($admin)
            ->get(route('books.create'))
            ->assertOk()
            ->assertSee('Modo previsualización activo')
            ->assertSee('Enviar tu manuscrito')
            ->assertDontSee('editorial_profile_mode');

        $this->actingAs($admin)
            ->get(route('books.index'))
            ->assertOk()
            ->assertSee('Mis proyectos EPUB 3')
            ->assertDontSee($clientBook->title);

        $file = UploadedFile::fake()->create(
            'express.docx',
            80,
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        );

        $this->actingAs($admin)
            ->post(route('books.store'), [
                'title' => 'Prueba Exprés desde Superadmin',
                'author' => 'Jesús López',
                'manuscript' => $file,
            ])
            ->assertRedirect();

        $created = Book::query()->where('title', 'Prueba Exprés desde Superadmin')->firstOrFail();

        $this->assertSame($admin->id, $created->user_id);
        $this->assertNull($created->editorial_profile_id);
        $this->assertSame(Book::SERVICE_EPUB_SIMPLE, $created->service_type);

        // In preview mode, show page hides admin-only controls
        $this->actingAs($admin)
            ->get(route('books.show', $created))
            ->assertOk()
            ->assertDontSee('Actualizar estado de producción');
    }

    public function test_admin_can_switch_to_publisher_view_and_return_to_admin_mode(): void
    {
        $admin = User::factory()->admin()->create();
        $otherPublisher = User::factory()->publisher()->create();

        $adminProfile = EditorialProfile::factory()->for($admin)->create([
            'publisher_brand' => 'Sello Interno OmniRead',
        ]);
        EditorialProfile::factory()->for($otherPublisher)->create([
            'publisher_brand' => 'Editorial Externa Ajena',
        ]);

        $otherBook = Book::factory()->for($otherPublisher)->create(['title' => 'Obra Externa']);

        // Switch to publisher preview
        $this->actingAs($admin)
            ->post(route('admin.view-mode.update'), ['mode' => AdminViewMode::MODE_PUBLISHER])
            ->assertRedirect();

        $this->actingAs($admin)
            ->get(route('books.create'))
            ->assertOk()
            ->assertSee('Modo previsualización activo')
            ->assertSee('Perfil editorial y lineamientos')
            ->assertSee($adminProfile->publisher_brand)
            ->assertDontSee('Editorial Externa Ajena');

        // Switch back to full Admin mode
        $this->actingAs($admin)
            ->post(route('admin.view-mode.update'), ['mode' => AdminViewMode::MODE_ADMIN])
            ->assertRedirect();

        $this->actingAs($admin)
            ->get(route('books.index'))
            ->assertOk()
            ->assertSee('Gestión editorial de proyectos')
            ->assertSee($otherBook->title)
            ->assertDontSee('Modo previsualización activo');

        $this->actingAs($admin)
            ->get(route('books.show', $otherBook))
            ->assertOk()
            ->assertSee('Actualizar estado de producción');
    }
}
