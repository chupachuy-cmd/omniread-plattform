<?php

namespace App\Enums;

enum DocumentType: string
{
    case Quote = 'quote';

    case Invoice = 'invoice';

    case Receipt = 'receipt';

    case PaymentProof = 'payment_proof';

    case PurchaseOrder = 'purchase_order';

    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Quote => 'Cotización',
            self::Invoice => 'Factura',
            self::Receipt => 'Recibo',
            self::PaymentProof => 'Comprobante de pago',
            self::PurchaseOrder => 'Orden de compra',
            self::Other => 'Otro documento',
        };
    }

    public function isInbound(): bool
    {
        return in_array($this, [self::PaymentProof, self::PurchaseOrder, self::Other], true);
    }

    /**
     * @return array<string, string>
     */
    public static function inboundOptions(): array
    {
        $options = [];

        foreach (self::cases() as $type) {
            if ($type->isInbound()) {
                $options[$type->value] = $type->label();
            }
        }

        return $options;
    }

    /**
     * @return list<string>
     */
    public static function inboundValues(): array
    {
        return array_map(
            static fn (self $type): string => $type->value,
            array_filter(self::cases(), static fn (self $type): bool => $type->isInbound()),
        );
    }
}
