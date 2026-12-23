<?php

namespace Tests\Feature;

use App\Enums\BookStatus;
use App\Models\Book;
use App\Models\BookActivity;
use App\Models\BookFile;
use App\Models\Deliverable;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BookActivityTest extends TestCase
{
    use RefreshDatabase;

    public function test_book_creation_is_recorded_in_activity_history(): void
    {
        Storage::fake('private');

        $author = User::factory()->authorSimple()->create();
        $manuscript = UploadedFile::fake()->create(
            'obra.docx',
            40,
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        );

        $this->actingAs($author)
            ->post(route('books.store'), [
                'title' => 'Obra con historial',
                'author' => 'Autora',
                'manuscript' => $manuscript,
            ])
            ->assertRedirect();

        $book = Book::query()->where('title', 'Obra con historial')->firstOrFail();
        $activity = $book->activities()
            ->where('action', BookActivity::ACTION_BOOK_CREATED)
            ->firstOrFail();

        $this->assertSame($author->id, $activity->user_id);
        $this->assertSame(['title' => 'Obra con historial'], $activity->properties);
    }

    public function test_status_change_is_recorded_with_previous_and_new_status(): void
    {
        Mail::fake();

        $admin = User::factory()->admin()->create();
        $owner = User::factory()->publisher()->create();
        $book = Book::factory()->for($owner)->create(['status' => BookStatus::Submitted->value]);

        $this->actingAs($admin)
            ->patch(route('books.status.update', $book), ['status' => BookStatus::InReview->value])
            ->assertRedirect(route('books.show', $book));

        $activity = $book->activities()
            ->where('action', BookActivity::ACTION_STATUS_CHANGED)
            ->firstOrFail();

        $this->assertSame($admin->id, $activity->user_id);
        $this->assertSame([
            'from' => BookStatus::Submitted->value,
            'to' => BookStatus::InReview->value,
        ], $activity->properties);
    }

    public function test_deliverable_upload_and_download_are_recorded(): void
    {
        Storage::fake('private');
        Mail::fake();

        $admin = User::factory()->admin()->create();
        $owner = User::factory()->authorSimple()->create();
        $book = Book::factory()->for($owner)->create(['status' => BookStatus::ReadyForDownload->value]);
        $file = UploadedFile::fake()->create('final.epub', 64, 'application/epub+zip');

        $this->actingAs($admin)
            ->post(route('books.deliverables.store', $book), [
                'title' => 'EPUB final',
                'type' => Deliverable::TYPE_EPUB_FILE,
                'deliverable_file' => $file,
            ])
            ->assertRedirect(route('books.show', $book));

        $deliverable = Deliverable::query()->firstOrFail();

        $uploadActivity = $book->activities()
            ->where('action', BookActivity::ACTION_DELIVERABLE_UPLOADED)
            ->firstOrFail();

        $this->assertSame($admin->id, $uploadActivity->user_id);
        $this->assertSame('EPUB final', $uploadActivity->properties['title']);

        $this->actingAs($owner)
            ->get(route('deliverables.download', $deliverable))
            ->assertOk();

        $downloadActivity = $book->activities()
            ->where('action', BookActivity::ACTION_DELIVERABLE_DOWNLOADED)
            ->firstOrFail();

        $this->assertSame($owner->id, $downloadActivity->user_id);
        $this->assertSame('client', $downloadActivity->properties['role']);
    }

    public function test_source_file_download_is_recorded(): void
    {
        Storage::fake('private');

        $owner = User::factory()->authorSimple()->create();
        $book = Book::factory()->for($owner)->create();
        $path = "books/{$book->id}/manuscript_original/source.docx";
        Storage::disk('private')->put($path, 'docx-binary');

        $bookFile = BookFile::factory()->for($book)->create([
            'original_filename' => 'source.docx',
            'storage_path' => $path,
        ]);

        $this->actingAs($owner)
            ->get(route('books.files.download', [$book, $bookFile]))
            ->assertOk();

        $activity = $book->activities()
            ->where('action', BookActivity::ACTION_SOURCE_FILE_DOWNLOADED)
            ->firstOrFail();

        $this->assertSame($owner->id, $activity->user_id);
        $this->assertSame('source.docx', $activity->properties['original_filename']);
    }

    public function test_admin_sees_activity_history_on_book_page(): void
    {
        Mail::fake();

        $admin = User::factory()->admin()->create();
        $book = Book::factory()->create(['status' => BookStatus::Submitted->value]);

        $this->actingAs($admin)
            ->patch(route('books.status.update', $book), ['status' => BookStatus::InReview->value]);

        $this->actingAs($admin)
            ->get(route('books.show', $book))
            ->assertOk()
            ->assertSee('Historial de actividad')
            ->assertSee('Estado de producción actualizado')
            ->assertSee('Recibido → En revisión');
    }

    public function test_client_does_not_see_activity_history(): void
    {
        $owner = User::factory()->authorSimple()->create();
        $book = Book::factory()->for($owner)->create();

        $this->actingAs($owner)
            ->get(route('books.show', $book))
            ->assertOk()
            ->assertDontSee('Historial de actividad');
    }
}
