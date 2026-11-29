<?php

namespace App\Enums;

enum PosOrderStatus: string
{
    case Open = 'open';
    case Unpaid = 'unpaid';
    case Paid = 'paid';
    case Cancelled = 'cancelled';
    case Refunded = 'refunded';
}
