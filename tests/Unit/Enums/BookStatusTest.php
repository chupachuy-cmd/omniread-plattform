<?php

namespace Tests\Unit\Enums;

use App\Enums\BookStatus;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class BookStatusTest extends TestCase
{
    public function test_values_follow_the_production_workflow_order(): void
    {
        $this->assertSame([
            'submitted',
            'in_review',
            'in_production',
            'quality_assurance',
            'ready_for_download',
            'completed',
        ], BookStatus::values());
    }

    /**
     * @return array<string, array{0: BookStatus, 1: list<BookStatus>}>
     */
    public static function allowedTransitions(): array
    {
        return [
            'submitted advances to review' => [
                BookStatus::Submitted,
                [BookStatus::InReview],
            ],
            'review advances or returns to submitted' => [
                BookStatus::InReview,
                [BookStatus::InProduction, BookStatus::Submitted],
            ],
            'production advances or returns to review' => [
                BookStatus::InProduction,
                [BookStatus::QualityAssurance, BookStatus::InReview],
            ],
            'quality assurance advances or returns to production' => [
                BookStatus::QualityAssurance,
                [BookStatus::ReadyForDownload, BookStatus::InProduction],
            ],
            'ready for download advances or returns to quality assurance' => [
                BookStatus::ReadyForDownload,
                [BookStatus::Completed, BookStatus::QualityAssurance],
            ],
        ];
    }

    /**
     * @param  list<BookStatus>  $expected
     */
    #[DataProvider('allowedTransitions')]
    public function test_allowed_transitions_match_the_workflow(BookStatus $from, array $expected): void
    {
        $this->assertSame($expected, $from->allowedTransitions());
    }

    public function test_completed_is_terminal(): void
    {
        $this->assertSame([], BookStatus::Completed->allowedTransitions());

        foreach (BookStatus::cases() as $target) {
            $this->assertFalse(BookStatus::Completed->canTransitionTo($target));
        }
    }

    public function test_skipping_and_distant_reversal_are_rejected(): void
    {
        $this->assertFalse(BookStatus::Submitted->canTransitionTo(BookStatus::InProduction));
        $this->assertFalse(BookStatus::InReview->canTransitionTo(BookStatus::QualityAssurance));
        $this->assertFalse(BookStatus::ReadyForDownload->canTransitionTo(BookStatus::InReview));
    }

    public function test_only_ready_and_completed_release_deliverables(): void
    {
        $this->assertFalse(BookStatus::Submitted->releasesDeliverables());
        $this->assertFalse(BookStatus::InReview->releasesDeliverables());
        $this->assertFalse(BookStatus::InProduction->releasesDeliverables());
        $this->assertFalse(BookStatus::QualityAssurance->releasesDeliverables());
        $this->assertTrue(BookStatus::ReadyForDownload->releasesDeliverables());
        $this->assertTrue(BookStatus::Completed->releasesDeliverables());
    }
}
