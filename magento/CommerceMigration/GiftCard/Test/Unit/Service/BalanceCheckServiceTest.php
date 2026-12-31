<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Test\Unit\Service;

use CommerceMigration\GiftCard\Model\Account;
use CommerceMigration\GiftCard\Service\AccountReader;
use CommerceMigration\GiftCard\Service\BalanceCheckService;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\TestCase;

/**
 * A card of another website looks like a code that does not exist.
 */
class BalanceCheckServiceTest extends TestCase
{
    public function testCardOfAnotherWebsiteIsNotValid(): void
    {
        $account = $this->createMock(Account::class);
        $account->method('getWebsiteId')->willReturn(2);
        $reader = $this->createMock(AccountReader::class);
        $reader->method('findByCode')->willReturn($account);
        $store = $this->createMock(StoreInterface::class);
        $store->method('getWebsiteId')->willReturn(1);
        $storeManager = $this->createMock(StoreManagerInterface::class);
        $storeManager->method('getStore')->willReturn($store);

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('not valid');
        (new BalanceCheckService($reader, $storeManager, $this->createMock(PriceCurrencyInterface::class)))
            ->describe('ABC');
    }
}
