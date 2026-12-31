<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Test\Unit\Service;

use CommerceMigration\GiftCard\Service\CardAllocator;
use PHPUnit\Framework\TestCase;

/**
 * Cards pay in the order they were added, never more than they hold or than is owed.
 */
class CardAllocatorTest extends TestCase
{
    public function testSecondCardPaysTheRest(): void
    {
        self::assertSame([20.0, 15.0, 0.0], (new CardAllocator())->allocate([20.0, 50.0, 10.0], 35.0));
    }

    public function testNothingOwedOrNothingHeld(): void
    {
        self::assertSame([0.0], (new CardAllocator())->allocate([20.0], -1.0));
        self::assertSame([0.0], (new CardAllocator())->allocate([-5.0], 10.0));
    }
}
