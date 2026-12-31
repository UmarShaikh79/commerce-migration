<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Test\Unit\Mapper;

use CommerceMigration\GiftCard\Data\AppliedCard;
use CommerceMigration\GiftCard\Data\AppliedCardFactory;
use CommerceMigration\GiftCard\Mapper\CardListMapper;
use Magento\Framework\Serialize\Serializer\Json;
use PHPUnit\Framework\TestCase;

/**
 * The stored list reads back as it was written.
 */
class CardListMapperTest extends TestCase
{
    public function testRoundTrip(): void
    {
        $stored = '[{"i":3,"c":"ABC","a":5,"ba":5,"authorized":5,"r":2}]';
        $cards = $this->mapper()->read($stored);

        self::assertSame(3, $cards[0]->getAccountId());
        self::assertSame($stored, $this->mapper()->write($cards));
    }

    public function testEmptyOptionalValuesAreNotWritten(): void
    {
        $stored = '[{"i":3,"c":"ABC","a":5,"ba":5}]';

        self::assertSame($stored, $this->mapper()->write($this->mapper()->read($stored)));
    }

    public function testUnreadableGivesNothing(): void
    {
        self::assertSame([], $this->mapper()->read('a:1:{}'));
        self::assertSame([], $this->mapper()->read(null));
        self::assertSame([], $this->mapper()->read('[{"x":1}]'));
    }

    private function mapper(): CardListMapper
    {
        $factory = $this->getMockBuilder(AppliedCardFactory::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['create'])
            ->getMock();
        $factory->method('create')->willReturnCallback(static fn () => new AppliedCard());

        return new CardListMapper($factory, new Json());
    }
}
