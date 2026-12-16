<?php

namespace App\Enums;

enum OrganisationType: string
{
    case Operator = 'operator';
    case Supplier = 'supplier';
    case Buyer = 'buyer';
}
