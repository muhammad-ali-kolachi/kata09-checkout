<?php

declare(strict_types=1);

namespace Kata\Checkout;

final class UnknownItemException extends \DomainException
{
    public function __construct(public readonly string $sku)
    {
        parent::__construct("No price is defined for item '$sku'.");
    }
}
