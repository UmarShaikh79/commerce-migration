<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Test\Unit\Service;

use CommerceMigration\GiftCard\Model\Account;
use CommerceMigration\GiftCard\Model\ResourceModel\Account as AccountResource;
use CommerceMigration\GiftCard\Service\AccountReader;
use CommerceMigration\GiftCard\Service\DeleteCardService;
use PHPUnit\Framework\TestCase;

class DeleteCardServiceTest extends TestCase
{
    public function testOnlyCardsThatExistAreCounted(): void
    {
        $account = $this->createStub(Account::class);
        $reader = $this->createStub(AccountReader::class);
        $reader->method('get')->willReturnCallback(static fn (int $id) => $id === 1 ? $account : null);
        $resource = $this->createMock(AccountResource::class);
        $resource->expects(self::once())->method('delete')->with($account);

        self::assertSame(1, (new DeleteCardService($reader, $resource))->delete([1, 2]));
    }
}
