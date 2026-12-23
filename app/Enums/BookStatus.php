<?php

namespace App\Enums;

enum BookStatus: string
{
    case Submitted = 'submitted';

    case InReview = 'in_review';

    case InProduction = 'in_production';

    case QualityAssurance = 'quality_assurance';

    case ReadyForDownload = 'ready_for_download';

    case Completed = 'completed';

    /**
     * Human-readable label for the production stage.
     */
    public function label(): string
    {
        return match ($this) {
            self::Submitted => 'Recibido',
            self::InReview => 'En revisión',
            self::InProduction => 'En producción',
            self::QualityAssurance => 'Control de calidad (QA)',
            self::ReadyForDownload => 'Listo para descarga',
            self::Completed => 'Completado',
        };
    }

    /**
     * Tailwind badge classes for the production stage.
     */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::Submitted => 'border-slate-300 bg-slate-100 text-slate-800',
            self::InReview => 'border-sky-300 bg-sky-50 text-sky-900',
            self::InProduction => 'border-indigo-300 bg-indigo-50 text-indigo-900',
            self::QualityAssurance => 'border-amber-300 bg-amber-50 text-amber-900',
            self::ReadyForDownload => 'border-emerald-300 bg-emerald-50 text-emerald-900',
            self::Completed => 'border-teal-300 bg-teal-50 text-teal-900',
        };
    }

    /**
     * Allowed next stages: one step forward or one step back.
     * Completed is terminal and has no further transitions.
     *
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Submitted => [self::InReview],
            self::InReview => [self::InProduction, self::Submitted],
            self::InProduction => [self::QualityAssurance, self::InReview],
            self::QualityAssurance => [self::ReadyForDownload, self::InProduction],
            self::ReadyForDownload => [self::Completed, self::QualityAssurance],
            self::Completed => [],
        };
    }

    /**
     * Determine whether the book may move from this stage to the target stage.
     */
    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
    }

    /**
     * Determine whether clients may access the final deliverables in this stage.
     */
    public function releasesDeliverables(): bool
    {
        return $this === self::ReadyForDownload || $this === self::Completed;
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(
            static fn (self $status): string => $status->value,
            self::cases(),
        );
    }

    /**
     * @return array<string, array{label: string, badge: string}>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $status) {
            $options[$status->value] = [
                'label' => $status->label(),
                'badge' => $status->badgeClasses(),
            ];
        }

        return $options;
    }
}
