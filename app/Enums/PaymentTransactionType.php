<?php

namespace App\Enums;

enum PaymentTransactionType: string
{
    case Capture = 'capture';
    case Refund = 'refund';
    case Reversal = 'reversal';
    case Chargeback = 'chargeback';
}
