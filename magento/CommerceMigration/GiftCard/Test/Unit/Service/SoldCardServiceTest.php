<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Test\Unit\Service;

use CommerceMigration\GiftCard\Exception\BalanceException;
use CommerceMigration\GiftCard\Model\Account;
use CommerceMigration\GiftCard\Model\ResourceModel\Account as AccountResource;
use CommerceMigration\GiftCard\Model\ResourceModel\SoldCards;
use CommerceMigration\GiftCard\Service\AccountReader;
use CommerceMigration\GiftCard\Service\SoldCardService;
use Magento\Sales\Model\Order\Item;
use PHPUnit\Framework\TestCase;

class SoldCardServiceTest extends TestCase
{
    public function testUnusedCardCanBeRefunded(): void
    {
        $this->service(25.0)->assertCanReturn($this->item(), 1);
        $this->addToAssertionCount(1);
    }

    public function testSpentCardCannotBeRefunded(): void
    {
        $this->expectException(BalanceException::class);
        $this->service(5.0)->assertCanReturn($this->item(), 1);
    }

    public function testLineWithoutAStoredAmountUsesItsPrice(): void
    {
        $item = $this->item(['giftcard_created_codes' => ['AAA']]);
        $this->service(25.0)->assertCanReturn($item, 1);
        $this->addToAssertionCount(1);
    }

    private function item(array $options = ['giftcard_amount' => 25, 'giftcard_created_codes' => ['AAA']]): Item
    {
        $item = $this->createMock(Item::class);
        $item->method('getProductOptions')->willReturn($options);
        $item->method('getBasePrice')->willReturn(25.0);
        $item->method('getQtyOrdered')->willReturn(1);

        return $item;
    }

    private function service(float $balance): SoldCardService
    {
        $account = $this->createMock(Account::class);
        $account->method('getStatus')->willReturn(1);
        $account->method('getBalance')->willReturn($balance);
        $reader = $this->createMock(AccountReader::class);
        $reader->method('findByCode')->willReturn($account);

        return new SoldCardService(
            $this->createMock(SoldCards::class),
            $reader,
            $this->createMock(AccountResource::class)
        );
    }
}
