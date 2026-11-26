<?php

declare(strict_types=1);

namespace Kata\Checkout\Tests;

use Kata\Checkout\Checkout;
use Kata\Checkout\Offer\MultiPrice;
use Kata\Checkout\PricingRules;
use Kata\Checkout\UnknownItemException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A direct port of the Ruby tests given in the kata description.
 */
final class CheckoutTest extends TestCase
{
    private static function rules(): PricingRules
    {
        return new PricingRules(
            unitPrices: ['A' => 50, 'B' => 30, 'C' => 20, 'D' => 15],
            offers: [
                new MultiPrice('A', 3, 130),
                new MultiPrice('B', 2, 45),
            ],
        );
    }

    private function price(string $goods): int
    {
        $co = new Checkout(self::rules());
        foreach (str_split($goods) as $item) {
            if ($item !== '') {
                $co->scan($item);
            }
        }

        return $co->total();
    }

    /** @return iterable<string, array{int, string}> */
    public static function totals(): iterable
    {
        yield 'empty'           => [0, ''];
        yield 'A'               => [50, 'A'];
        yield 'AB'              => [80, 'AB'];
        yield 'CDBA'            => [115, 'CDBA'];

        yield 'AA'              => [100, 'AA'];
        yield 'AAA'             => [130, 'AAA'];
        yield 'AAAA'            => [180, 'AAAA'];
        yield 'AAAAA'           => [230, 'AAAAA'];
        yield 'AAAAAA'          => [260, 'AAAAAA'];

        yield 'AAAB'            => [160, 'AAAB'];
        yield 'AAABB'           => [175, 'AAABB'];
        yield 'AAABBD'          => [190, 'AAABBD'];
        yield 'DABABA (order)'  => [190, 'DABABA'];
    }

    #[DataProvider('totals')]
    public function testTotals(int $expected, string $goods): void
    {
        self::assertSame($expected, $this->price($goods));
    }

    public function testIncremental(): void
    {
        $co = new Checkout(self::rules());
        self::assertSame(0, $co->total());
        $co->scan('A'); self::assertSame(50, $co->total());
        $co->scan('B'); self::assertSame(80, $co->total());
        $co->scan('A'); self::assertSame(130, $co->total());
        $co->scan('A'); self::assertSame(160, $co->total());
        $co->scan('B'); self::assertSame(175, $co->total());
    }

    public function testScanningAnUnknownItemIsRejected(): void
    {
        $co = new Checkout(self::rules());

        $this->expectException(UnknownItemException::class);
        $co->scan('Z');
    }

    public function testRulesArePassedInPerTransaction(): void
    {
        $nextWeek = new PricingRules(['A' => 45], [new MultiPrice('A', 2, 80)]);

        $thisWeekCo = new Checkout(self::rules());
        $nextWeekCo = new Checkout($nextWeek);
        foreach (['A', 'A', 'A'] as $item) {
            $thisWeekCo->scan($item);
            $nextWeekCo->scan($item);
        }

        self::assertSame(130, $thisWeekCo->total());
        self::assertSame(125, $nextWeekCo->total()); // 80 + 45
    }
}
