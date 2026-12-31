<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Test\Unit\Service;

use CommerceMigration\GiftCard\Data\AppliedCard;
use CommerceMigration\GiftCard\Data\AppliedCardFactory;
use CommerceMigration\GiftCard\Mapper\CardListMapper;
use CommerceMigration\GiftCard\Service\AccountReader;
use CommerceMigration\GiftCard\Service\CartService;
use Magento\Framework\Exception\LocalizedException;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Model\Quote;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\TestCase;

/**
 * A card is only added to a cart that has products, and only when it exists.
 */
class CartServiceTest extends TestCase
{
    public function testEmptyCartIsRefused(): void
    {
        $this->expectException(LocalizedException::class);
        $this->service()->apply($this->quote(0), 'ABC');
    }

    public function testUnknownCodeIsRefused(): void
    {
        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('not valid');
        $this->service()->apply($this->quote(1), 'ABC');
    }

    private function quote(int $items): Quote
    {
        $quote = $this->getMockBuilder(Quote::class)
            ->disableOriginalConstructor()
            ->onlyMethods([])
            ->getMock();
        $quote->setData('items_count', $items);

        return $quote;
    }

    private function service(): CartService
    {
        $factory = $this->getMockBuilder(AppliedCardFactory::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['create'])
            ->getMock();
        $factory->method('create')->willReturnCallback(static fn () => new AppliedCard());

        return new CartService(
            $this->createMock(CardListMapper::class),
            $factory,
            $this->createMock(AccountReader::class),
            $this->createMock(CartRepositoryInterface::class),
            $this->createMock(StoreManagerInterface::class)
        );
    }
}
