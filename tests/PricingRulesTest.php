<?php

declare(strict_types=1);

namespace Kata\Checkout\Tests;

use Kata\Checkout\Basket;
use Kata\Checkout\Offer\Bundle;
use Kata\Checkout\Offer\BuyNGetMFree;
use Kata\Checkout\Offer\MultiPrice;
use Kata\Checkout\PricingRules;
use PHPUnit\Framework\TestCase;

final class PricingRulesTest extends TestCase
{
    private const PRICES = ['A' => 50, 'B' => 30, 'C' => 20, 'D' => 15];

    public function testBuyTwoGetOneFree(): void
    {
        $rules = new PricingRules(self::PRICES, [new BuyNGetMFree('C', 2, 1)]);

        self::assertSame(40, $rules->priceOf(new Basket(['C' => 2])));
        self::assertSame(40, $rules->priceOf(new Basket(['C' => 3])));
        self::assertSame(60, $rules->priceOf(new Basket(['C' => 4])));
        self::assertSame(80, $rules->priceOf(new Basket(['C' => 6])));
    }

    public function testCrossItemBundle(): void
    {
        $rules = new PricingRules(self::PRICES, [new Bundle(['C', 'D'], 30)]);

        self::assertSame(30, $rules->priceOf(new Basket(['C' => 1, 'D' => 1])));
        self::assertSame(75, $rules->priceOf(new Basket(['C' => 2, 'D' => 3]))); // 2 bundles (60) + 1 extra D (15)
    }

    public function testOffersAreAppliedInOrderAndNeverDoubleCountAnItem(): void
    {
        // 4 x A: the multi-price claims 3 first, so the bundle can only use the 4th A.
        $rules = new PricingRules(self::PRICES, [
            new MultiPrice('A', 3, 130),
            new Bundle(['A', 'B'], 60),
        ]);

        self::assertSame(130 + 60 + 30, $rules->priceOf(new Basket(['A' => 4, 'B' => 2])));
    }

    public function testInvalidUnitPriceIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new PricingRules(['A' => -1]);
    }
}
