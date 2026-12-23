<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Draft = 'draft';

    case Quoted = 'quoted';

    case Accepted = 'accepted';

    case Invoiced = 'invoiced';

    case PartiallyPaid = 'partially_paid';

    case Paid = 'paid';

    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Borrador',
            self::Quoted => 'Cotizado',
            self::Accepted => 'Aceptado',
            self::Invoiced => 'Facturado',
            self::PartiallyPaid => 'Pago parcial',
            self::Paid => 'Pagado',
            self::Cancelled => 'Cancelado',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Draft => 'border-slate-300 bg-slate-100 text-slate-800',
            self::Quoted => 'border-sky-300 bg-sky-50 text-sky-900',
            self::Accepted => 'border-indigo-300 bg-indigo-50 text-indigo-900',
            self::Invoiced => 'border-amber-300 bg-amber-50 text-amber-900',
            self::PartiallyPaid => 'border-orange-300 bg-orange-50 text-orange-900',
            self::Paid => 'border-emerald-300 bg-emerald-50 text-emerald-900',
            self::Cancelled => 'border-rose-300 bg-rose-50 text-rose-900',
        };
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
}
