<?php

namespace App\Enums;

enum DocumentDirection: string
{
    case Inbound = 'inbound';

    case Outbound = 'outbound';

    public function label(): string
    {
        return match ($this) {
            self::Inbound => 'Recibido del cliente',
            self::Outbound => 'Emitido por OmniRead',
        };
    }
}
