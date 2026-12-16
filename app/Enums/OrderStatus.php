<?php

namespace App\Enums;

enum OrderStatus: string
{
    case DRAFT = 'draft';
    case CONFIRMED = 'confirmed';
    case PARTIALLY_SHIPPED = 'partially_shipped';
    case COMPLETED = 'completed';
    case CANCELLED = 'cancelled';
}
