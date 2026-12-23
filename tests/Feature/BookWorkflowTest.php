<?php

namespace Tests\Feature;

use App\Enums\BookStatus;
use App\Mail\BookStatusUpdated;
use App\Models\Book;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class BookWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_advance_a_book_to_the_next_stage(): void
    {
        $admin = User::factory()->admin()->create();
        $book = Book::factory()->create(['status' => BookStatus::Submitted->value]);

        $this->actingAs($admin)
            ->patch(route('books.status.update', $book), ['status' => BookStatus::InReview->value])
            ->assertRedirect(route('books.show', $book));

        $this->assertSame(BookStatus::InReview->value, $book->fresh()->status);
    }

    public function test_admin_can_move_a_book_back_one_stage(): void
    {
        $admin = User::factory()->admin()->create();
        $book = Book::factory()->create(['status' => BookStatus::InProduction->value]);

        $this->actingAs($admin)
            ->patch(route('books.status.update', $book), ['status' => BookStatus::InReview->value])
            ->assertRedirect(route('books.show', $book));

        $this->assertSame(BookStatus::InReview->value, $book->fresh()->status);
    }

    /**
     * @return array<string, array{0: BookStatus, 1: BookStatus, 2: string}>
     */
    public static function illegalTransitions(): array
    {
        return [
            'submitted cannot skip to production' => [
                BookStatus::Submitted,
                BookStatus::InProduction,
                'No se puede cambiar el estado de «Recibido» a «En producción».',
            ],
            'review cannot skip quality assurance' => [
                BookStatus::InReview,
                BookStatus::QualityAssurance,
                'No se puede cambiar el estado de «En revisión» a «Control de calidad (QA)».',
            ],
            'ready for download cannot reverse two stages' => [
                BookStatus::ReadyForDownload,
                BookStatus::InReview,
                'No se puede cambiar el estado de «Listo para descarga» a «En revisión».',
            ],
            'completed is terminal' => [
                BookStatus::Completed,
                BookStatus::InReview,
                'No se puede cambiar el estado de «Completado» a «En revisión».',
            ],
        ];
    }

    #[DataProvider('illegalTransitions')]
    public function test_admin_cannot_make_an_illegal_transition(
        BookStatus $from,
        BookStatus $target,
        string $expectedMessage,
    ): void {
        $admin = User::factory()->admin()->create();
        $book = Book::factory()->create(['status' => $from->value]);

        $this->actingAs($admin)
            ->patch(route('books.status.update', $book), ['status' => $target->value])
            ->assertSessionHasErrors(['status' => $expectedMessage]);

        $this->assertSame($from->value, $book->fresh()->status);
    }

    public function test_status_update_notifies_the_client_and_renders_the_email(): void
    {
        Mail::fake();

        $admin = User::factory()->admin()->create();
        $owner = User::factory()->publisher()->create();
        $book = Book::factory()->for($owner)->create(['status' => BookStatus::Submitted->value]);

        $this->actingAs($admin)
            ->patch(route('books.status.update', $book), ['status' => BookStatus::InReview->value])
            ->assertRedirect(route('books.show', $book));

        Mail::assertSent(BookStatusUpdated::class, function (BookStatusUpdated $mail) use ($owner): bool {
            return $mail->hasTo($owner->email);
        });

        $rendered = (new BookStatusUpdated($book->fresh(), BookStatus::Submitted, BookStatus::InReview))->render();

        $this->assertStringContainsString('En revisión', $rendered);
    }
}
