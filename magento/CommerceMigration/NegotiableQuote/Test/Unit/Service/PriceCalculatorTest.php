<?php
/**
 * @package CommerceMigration_NegotiableQuote
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\NegotiableQuote\Test\Unit\Service;

use CommerceMigration\NegotiableQuote\Exception\QuoteException;
use CommerceMigration\NegotiableQuote\Service\PriceCalculator;
use PHPUnit\Framework\TestCase;

/**
 * The three kinds of offer.
 */
class PriceCalculatorTest extends TestCase
{
    public function testGivesOneFactorForEachKind(): void
    {
        $calculator = new PriceCalculator();

        self::assertEqualsWithDelta(0.9, $calculator->factor(1, 10, 200), 0.0001);
        self::assertEqualsWithDelta(0.75, $calculator->factor(2, 50, 200), 0.0001);
        self::assertEqualsWithDelta(0.5, $calculator->factor(3, 100, 200), 0.0001);
    }

    public function testRefusesARaiseOrAFreeCart(): void
    {
        $this->expectException(QuoteException::class);
        (new PriceCalculator())->factor(3, 201, 200);
    }
}
