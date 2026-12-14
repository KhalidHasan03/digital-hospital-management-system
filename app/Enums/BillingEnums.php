<?php

namespace App\Enums;

enum BillStatus: string
{
    case Open = 'open';
    case Closed = 'closed';
    case Cancelled = 'cancelled';
}

enum InvoiceStatus: string
{
    case Issued = 'issued';
    case PartiallyPaid = 'partially_paid';
    case Paid = 'paid';
    case Void = 'void';
}

enum PaymentType: string
{
    case Payment = 'payment';
    case Refund = 'refund';
}
