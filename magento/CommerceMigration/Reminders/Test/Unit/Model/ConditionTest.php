<?php
/**
 * @package CommerceMigration_Reminders
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Reminders\Test\Unit\Model;

use CommerceMigration\Reminders\Model\Condition;
use CommerceMigration\Reminders\Model\ConditionMatcher;
use CommerceMigration\Reminders\Model\Schedule;
use PHPUnit\Framework\TestCase;

/**
 * Stored conditions, who meets them, and when to send again.
 */
class ConditionTest extends TestCase
{
    private const CART = ['days' => 5, 'subtotal' => '80.0000', 'grand_total' => '96', 'items_count' => 2,
        'items_qty' => '3', 'is_virtual' => 0, 'coupon_code' => '', 'skus' => ['AB-1', 'CD-2'], 'store_ids' => [1]];

    public function testWhatIsWrittenIsReadAndMatched(): void
    {
        $condition = new Condition();
        $matcher = new ConditionMatcher();
        $tree = $condition->read($condition->write('cart', 3, [['Cart\\Amount', '>=', '50', 'subtotal']]));

        self::assertSame('Cart >= 3 (Cart Amount subtotal >= 50)', $condition->describe($tree));
        self::assertTrue($matcher->matches($tree, ['cart' => self::CART]));
        self::assertFalse($matcher->matches($tree, ['cart' => ['subtotal' => 10] + self::CART]));
        self::assertFalse($matcher->matches($tree, ['cart' => ['days' => 1] + self::CART]));
        self::assertFalse($matcher->matches($tree, []));
    }

    public function testAnyOfAndNoneOf(): void
    {
        $prefix = 'Magento\\Reminder\\Model\\Rule\\Condition\\';
        $sku = static fn (string $value) => ['type' => $prefix . 'Cart\\Sku', 'operator' => '{}', 'value' => $value];
        $tree = static fn (string $aggregator, string $wanted) => (string) json_encode([
            'type' => $prefix . 'Combine\\Root', 'aggregator' => 'all', 'value' => '1',
            'conditions' => [['type' => $prefix . 'Cart', 'operator' => '>=', 'value' => '1',
                'aggregator' => 'all', 'conditions' => [[
                    'type' => $prefix . 'Cart\\Subcombine', 'aggregator' => $aggregator, 'value' => $wanted,
                    'conditions' => [$sku('AB'), $sku('ZZ')],
                ]]]],
        ]);
        $matches = fn (string $a, string $w): bool => (new ConditionMatcher())->matches(
            (new Condition())->read($tree($a, $w)),
            ['cart' => self::CART]
        );

        self::assertTrue($matches('any', '1'));
        self::assertFalse($matches('all', '1'));
        self::assertFalse($matches('all', '0'));
        self::assertTrue($matches('any', '0'));
    }

    public function testAPartWeCannotRunStopsTheWholeRule(): void
    {
        $condition = new Condition();
        $unknown = str_replace('Amount', 'Attributes', $condition->write('cart', 3, [['Cart\\Amount', '>=', '5', '']]));

        self::assertNull($condition->read($unknown));
        self::assertNull($condition->read(''));
    }

    public function testSentOnceThenOnTheScheduledDays(): void
    {
        $schedule = new Schedule();
        $now = strtotime('2026-03-10 09:00:00 UTC');

        self::assertTrue($schedule->isDue(null, null, '', $now));
        self::assertFalse($schedule->isDue('2026-03-07 06:00:00', '2026-03-07 06:00:00', '', $now));
        self::assertTrue($schedule->isDue('2026-03-07 06:00:00', '2026-03-07 06:00:00', '3,7', $now));
        self::assertFalse($schedule->isDue('2026-03-07 06:00:00', '2026-03-10 06:00:00', '3,7', $now));
    }
}
