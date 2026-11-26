<?php

declare(strict_types=1);

namespace Kata\Checkout\Offer;

use Kata\Checkout\Basket;

/**
 * A special pricing rule.
 *
 * An offer looks at the basket, removes ("claims") the items it prices,
 * and returns what it charges for them in cents. Items it doesn't claim
 * are left for later offers or for unit pricing.
 */
interface Offer
{
    public function apply(Basket $basket): int;
}
