<?php

declare(strict_types=1);

namespace Kata\Checkout;

/**
 * A single checkout transaction.
 *
 * The checkout only records WHAT was scanned. It knows nothing about
 * prices or offers: working out the cost is delegated entirely to the
 * PricingRules passed in when the transaction starts.
 */
final class Checkout
{
    /** @var array<string, int> SKU => quantity scanned */
    private array $scanned = [];

    public function __construct(private readonly PricingRules $pricingRules)
    {
    }

    public function scan(string $sku): void
    {
        if (!$this->pricingRules->canPrice($sku)) {
            throw new UnknownItemException($sku);
        }

        $this->scanned[$sku] = ($this->scanned[$sku] ?? 0) + 1;
    }

    /**
     * Running total in cents.
     *
     * Recalculated from scratch on every call, because scanning one more
     * item can change which offers apply (e.g. the 3rd 'A' completes a deal).
     */
    public function total(): int
    {
        return $this->pricingRules->priceOf(new Basket($this->scanned));
    }
}
