<?php

namespace App\Enums;

enum PaymentOutcome: string
{
    case Paid = 'paid';
    case AmountMismatch = 'amount_mismatch';
    case AlreadyPaid = 'already_paid';
}
