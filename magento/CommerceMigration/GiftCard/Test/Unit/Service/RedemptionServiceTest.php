<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Test\Unit\Service;

use CommerceMigration\GiftCard\Data\AppliedCard;
use CommerceMigration\GiftCard\Exception\BalanceException;
use CommerceMigration\GiftCard\Mapper\CardListMapper;
use CommerceMigration\GiftCard\Model\Account;
use CommerceMigration\GiftCard\Service\AccountReader;
use CommerceMigration\GiftCard\Service\AccountSaveService;
use CommerceMigration\GiftCard\Service\BalanceService;
use CommerceMigration\GiftCard\Service\RedemptionService;
use Magento\Framework\App\ResourceConnection;
use Magento\Sales\Model\Order;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\TestCase;

class RedemptionServiceTest extends TestCase
{
    /** @var array */
    private array $changes = [];

    public function testGivesBackToTheFirstCardFirstAndSkipsWhatWentBack(): void
    {
        $first = $this->card(1, 20, 15);
        $second = $this->card(2, 15, 0);
        $reader = $this->reader($this->account(7));

        $shares = $this->service([$first, $second], $reader)->giveBack($this->createMock(Order::class), 12.0, '');

        self::assertSame([5.0, 7.0], [$shares[0]->getAmount(), $shares[1]->getAmount()]);
        self::assertSame([[7, 5.0], [7, 7.0]], $this->changes);
        self::assertSame(20.0, $first->getReturned());
        self::assertSame(7.0, $second->getReturned());
    }

    public function testADeletedCardIsMadeAgain(): void
    {
        $saver = $this->createMock(AccountSaveService::class);
        $saver->expects(self::once())->method('restore')->with('CODE1', 1, 'note')->willReturn(9);
        $service = $this->service([$this->card(1, 20, 0)], $this->reader(null), $saver);

        $service->giveBack($this->createMock(Order::class), 4.0, 'note');

        self::assertSame([[9, 4.0]], $this->changes);
    }

    public function testARefundIsRefusedForACardThatIsSwitchedOff(): void
    {
        $account = $this->account(7);
        $account->method('getStatus')->willReturn(0);
        $reader = $this->reader($account);
        $reader->method('get')->willReturn($account);

        $this->expectException(BalanceException::class);
        $this->service([$this->card(1, 20, 0)], $reader)->giveBack($this->createMock(Order::class), 4.0, '', true);
    }

    private function card(int $id, float $base, float $returned): AppliedCard
    {
        return new AppliedCard(
            ['account_id' => $id, 'code' => 'CODE' . $id, 'base_amount' => $base, 'returned' => $returned]
        );
    }

    private function account(int $id): Account
    {
        $account = $this->createMock(Account::class);
        $account->method('getId')->willReturn($id);

        return $account;
    }

    private function reader(?Account $account): AccountReader
    {
        $reader = $this->createMock(AccountReader::class);
        $reader->method('findByCode')->willReturn($account);

        return $reader;
    }

    private function service(array $cards, AccountReader $reader, ?AccountSaveService $saver = null): RedemptionService
    {
        $mapper = $this->createMock(CardListMapper::class);
        $mapper->method('read')->willReturn($cards);
        $mapper->method('write')->willReturn('');
        $balance = $this->createMock(BalanceService::class);
        $balance->method('change')->willReturnCallback(function (int $id, float $amount): void {
            $this->changes[] = [$id, $amount];
        });
        $store = $this->createMock(StoreInterface::class);
        $store->method('getWebsiteId')->willReturn(1);
        $stores = $this->createMock(StoreManagerInterface::class);
        $stores->method('getStore')->willReturn($store);

        return new RedemptionService(
            $mapper,
            $reader,
            $balance,
            $this->createMock(ResourceConnection::class),
            $stores,
            $saver ?? $this->createMock(AccountSaveService::class)
        );
    }
}
