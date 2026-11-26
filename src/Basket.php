<?php

declare(strict_types=1);

namespace Kata\Checkout;

/**
 * The items still waiting to be priced during a single total() calculation.
 *
 * Offers "claim" items by taking them out of the basket, so the same item
 * can never be discounted twice. Whatever is left at the end is charged
 * at its unit price.
 */
final class Basket
{
    /** @param array<string, int> $quantities SKU => quantity */
    public function __construct(private array $quantities = [])
    {
    }

    public function quantityOf(string $sku): int
    {
        return $this->quantities[$sku] ?? 0;
    }

    public function take(string $sku, int $quantity): void
    {
        if ($quantity < 0 || $quantity > $this->quantityOf($sku)) {
            throw new \LogicException(
                sprintf('Cannot take %d x %s, only %d left.', $quantity, $sku, $this->quantityOf($sku))
            );
        }

        $this->quantities[$sku] = $this->quantityOf($sku) - $quantity;
    }

    /** @return array<string, int> SKU => quantity, only items still remaining */
    public function remaining(): array
    {
        return array_filter($this->quantities, static fn (int $qty): bool => $qty > 0);
    }
}
