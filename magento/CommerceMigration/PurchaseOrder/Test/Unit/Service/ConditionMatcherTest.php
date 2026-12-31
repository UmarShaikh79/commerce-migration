<?php
/**
 * @package CommerceMigration_PurchaseOrder
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\PurchaseOrder\Test\Unit\Service;

use CommerceMigration\PurchaseOrder\Data\Cart;
use CommerceMigration\PurchaseOrder\Service\ConditionMatcher;
use Magento\Directory\Model\CurrencyFactory;
use PHPUnit\Framework\TestCase;

/**
 * Matching approval rules.
 */
class ConditionMatcherTest extends TestCase
{
    public function testComparesTheTotal(): void
    {
        $over = [
            'aggregator' => 'all',
            'conditions' => [['attribute' => 'grand_total', 'operator' => '>', 'value' => '100']]
        ];
        $matcher = new ConditionMatcher($this->createStub(CurrencyFactory::class));

        self::assertTrue($matcher->matches($over, new Cart(100.01)));
        self::assertFalse($matcher->matches($over, new Cart(100.0)));
    }

    public function testAsksForApprovalWhenItCannotRead(): void
    {
        $unknown = ['conditions' => [['attribute' => 'something_else', 'operator' => '>', 'value' => '1']]];

        $matcher = new ConditionMatcher($this->createStub(CurrencyFactory::class));

        self::assertTrue($matcher->matches($unknown, new Cart(1.0)));
    }
}
