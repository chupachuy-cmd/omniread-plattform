<?php

namespace App\Enums;

enum QuoteStatus: string
{
    case Draft = 'draft';

    case Issued = 'issued';

    case Accepted = 'accepted';

    case Rejected = 'rejected';

    case Expired = 'expired';

    case Superseded = 'superseded';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Borrador',
            self::Issued => 'Emitida',
            self::Accepted => 'Aceptada',
            self::Rejected => 'Rechazada',
            self::Expired => 'Vencida',
            self::Superseded => 'Reemplazada',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Draft => 'border-slate-300 bg-slate-100 text-slate-800',
            self::Issued => 'border-sky-300 bg-sky-50 text-sky-900',
            self::Accepted => 'border-emerald-300 bg-emerald-50 text-emerald-900',
            self::Rejected => 'border-rose-300 bg-rose-50 text-rose-900',
            self::Expired => 'border-amber-300 bg-amber-50 text-amber-900',
            self::Superseded => 'border-slate-300 bg-slate-100 text-slate-600',
        };
    }
}
