# Kata09: Back to the Checkout (PHP)

A solution to [CodeKata 09 – Back to the Checkout](http://codekata.com/kata/kata09-back-to-the-checkout/):
a supermarket checkout that totals scanned items using pricing rules that are
passed in per transaction.

```php
$rules = new PricingRules(
    unitPrices: ['A' => 50, 'B' => 30, 'C' => 20, 'D' => 15],
    offers: [
        new MultiPrice('A', 3, 130),   // 3 for 130
        new MultiPrice('B', 2, 45),    // 2 for 45
    ],
);

$co = new Checkout($rules);
$co->scan('B');
$co->scan('A');
$co->scan('B');
$co->total(); // 95
```

## Running it

Requires PHP 8.2+ and Composer.

```bash
composer install
composer test          # or: vendor/bin/phpunit --testdox
```

`tests/CheckoutTest.php` ports the Ruby tests from the kata description
one-for-one (`test_totals` and `test_incremental`).

## Design

The kata's real goal is decoupling: *the checkout shouldn't know about
particular items and their pricing strategies, and new styles of pricing
rule should be easy to add.*

```
Checkout ──uses──▶ PricingRules ──holds──▶ unit prices  (SKU => cents)
   │                    │
   │ counts scans       └──holds──▶ Offer[]  (ordered)
   ▼                                  ├─ MultiPrice    "3 A for 130"
 Basket  ◀── offers claim items ──────├─ BuyNGetMFree  "buy 2 C, get 1 free"
                                      └─ Bundle        "C + D for 30"
```

| Class | Responsibility |
|---|---|
| `Checkout` | Records what was scanned (SKU → quantity). Knows nothing about prices. |
| `PricingRules` | This week's catalogue: unit prices plus an ordered list of offers. Turns a basket into a total. |
| `Basket` | The items still waiting to be priced during **one** `total()` calculation. |
| `Offer` (interface) | One method: `apply(Basket): int`. It claims the items it prices and returns their cost. |

### The pricing algorithm

1. Build a fresh `Basket` from everything scanned so far.
2. Apply each offer **in order**. An offer *takes* the items it prices out of
   the basket and returns what it charges for them.
3. Charge whatever is left in the basket at its unit price.

Because offers take items out of the basket, **no item can ever be discounted
twice**, and leftovers (e.g. the 4th `A` in `AAAA`) fall through to unit price
on their own.

### Key decisions

- **Money is stored as integer cents.** That avoids floating-point rounding errors.
- **`total()` is recalculated from scratch on every call.** Scanning one more
  item can change which offers apply (the 3rd `A` completes a deal), so a
  running sum would be wrong. The scanned list is tiny, so recalculating is cheap.
- **Scan order doesn't matter.** The checkout stores quantities, not a sequence
  (`DABABA` == `AAABBD`).
- **Offers receive the whole basket, not just one SKU's quantity.** That makes
  cross-item deals (`Bundle`) possible without changing the interface.
- **`BuyNGetMFree` only claims the free items** (at 0) and leaves the paid ones
  for unit pricing, so it never duplicates a price that could go stale.
- **Unknown items fail fast**: scanning a SKU with no price throws
  `UnknownItemException` immediately, rather than at `total()`.
- **Adding a new kind of deal = add one class implementing `Offer`.**
  `Checkout` and `PricingRules` stay closed for modification (Open/Closed
  Principle, Strategy pattern).

### Known trade-offs / possible extensions

- **Greedy, ordered offer application.** When offers overlap (e.g. "3 A for
  130" vs "A + B for 60"), the first offer listed wins. That is predictable and
  easy to explain to a shop, but it doesn't always give the customer the
  cheapest possible total. Finding the optimal combination is a search problem
  (try the permutations, or use dynamic programming over the basket) and would
  slot in as an alternative `PricingRules` strategy.
- **Rule configuration.** Rules are built in code here. In a real system they'd
  come from a database or JSON. A small factory mapping
  `{"type": "multi_price", "sku": "A", "qty": 3, "price": 130}` to an `Offer`
  would be the only new piece.
- **Weighed goods** ("$1.99 per pound") would need `scan()` to accept a
  quantity or weight, which is a deliberate interface change.
- **Receipts.** Offers could return line items instead of an `int`, so the
  receipt can show "3 x A @ 130" and the savings.
