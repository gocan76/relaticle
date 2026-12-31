<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum QuotationBalanceTerm: string implements HasLabel
{
    case Days30 = '30 gg';

    case Days60 = '60 gg';

    case Days90 = '90 gg';

    case OnDelivery = 'alla consegna';

    case OnInvoice = 'vista fattura';

    public function getLabel(): string
    {
        return $this->value;
    }
}
