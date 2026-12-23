<?php

namespace App\Enums;

enum DocumentStatus: string
{
    case Received = 'received';

    case UnderReview = 'under_review';

    case Accepted = 'accepted';

    case Rejected = 'rejected';

    case Superseded = 'superseded';

    public function label(): string
    {
        return match ($this) {
            self::Received => 'Recibido',
            self::UnderReview => 'En revisión',
            self::Accepted => 'Aceptado',
            self::Rejected => 'Rechazado',
            self::Superseded => 'Reemplazado',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Received => 'border-sky-300 bg-sky-50 text-sky-900',
            self::UnderReview => 'border-amber-300 bg-amber-50 text-amber-900',
            self::Accepted => 'border-emerald-300 bg-emerald-50 text-emerald-900',
            self::Rejected => 'border-rose-300 bg-rose-50 text-rose-900',
            self::Superseded => 'border-slate-300 bg-slate-100 text-slate-600',
        };
    }

    /**
     * @return list<string>
     */
    public static function reviewableValues(): array
    {
        return [self::Accepted->value, self::Rejected->value];
    }
}
