<?php

namespace App\Enums;

enum InvoiceStatus: string
{
    case Draft = 'draft';

    case Issued = 'issued';

    case PartiallyPaid = 'partially_paid';

    case Paid = 'paid';

    case Void = 'void';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Borrador',
            self::Issued => 'Emitida',
            self::PartiallyPaid => 'Pago parcial',
            self::Paid => 'Pagada',
            self::Void => 'Anulada',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Draft => 'border-slate-300 bg-slate-100 text-slate-800',
            self::Issued => 'border-sky-300 bg-sky-50 text-sky-900',
            self::PartiallyPaid => 'border-orange-300 bg-orange-50 text-orange-900',
            self::Paid => 'border-emerald-300 bg-emerald-50 text-emerald-900',
            self::Void => 'border-rose-300 bg-rose-50 text-rose-900',
        };
    }

    public function acceptsPayments(): bool
    {
        return $this === self::Issued || $this === self::PartiallyPaid;
    }
}
