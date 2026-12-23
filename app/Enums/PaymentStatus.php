<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Pending = 'pending';

    case Confirmed = 'confirmed';

    case Refunded = 'refunded';
}
