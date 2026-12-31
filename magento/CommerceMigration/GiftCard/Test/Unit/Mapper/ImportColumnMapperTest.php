<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Test\Unit\Mapper;

use CommerceMigration\GiftCard\Mapper\ImportColumnMapper;
use PHPUnit\Framework\TestCase;

class ImportColumnMapperTest extends TestCase
{
    public function testAGivenSettingStopsFollowingTheStore(): void
    {
        $values = (new ImportColumnMapper())->attributes(['giftcard_lifetime' => '30', 'giftcard_type' => 'Virtual']);

        self::assertSame(0, $values['use_config_lifetime']);
        self::assertSame('30', $values['lifetime']);
        self::assertSame(1, $values['use_config_is_redeemable']);
        self::assertArrayNotHasKey('is_redeemable', $values);
        self::assertNull($values['weight']);
    }

    public function testAmountsAreSplitAndTextIsLeftOut(): void
    {
        $mapper = new ImportColumnMapper();

        self::assertSame([10.0, 20.0], $mapper->amounts(['giftcard_amount' => '10|x|20'], '|'));
        self::assertNull($mapper->amounts([], '|'));
    }

    public function testANewCardNeedsAnAmountOrAnOpenOne(): void
    {
        $mapper = new ImportColumnMapper();

        self::assertFalse($mapper->hasPrice(['sku' => 'card']));
        self::assertTrue($mapper->hasPrice(['giftcard_allow_open_amount' => '1']));
    }
}
