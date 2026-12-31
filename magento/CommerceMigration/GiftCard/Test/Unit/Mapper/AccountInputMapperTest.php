<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Test\Unit\Mapper;

use CommerceMigration\GiftCard\Data\AccountInput;
use CommerceMigration\GiftCard\Data\AccountInputFactory;
use CommerceMigration\GiftCard\Mapper\AccountInputMapper;
use Magento\Framework\Stdlib\DateTime\Filter\Date;
use PHPUnit\Framework\TestCase;

/**
 * The expiry date arrives in the admin's locale format.
 */
class AccountInputMapperTest extends TestCase
{
    public function testLocaleDateIsConverted(): void
    {
        self::assertSame('2027-06-30', $this->map('6/30/2027', '2027-06-30'));
    }

    public function testStoredFormatIsKept(): void
    {
        self::assertSame('2027-06-30', $this->map('2027-06-30', 'not used'));
    }

    public function testNoDate(): void
    {
        self::assertNull($this->map('', 'not used'));
    }

    private function map(string $posted, string $filtered): ?string
    {
        $factory = $this->getMockBuilder(AccountInputFactory::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['create'])
            ->getMock();
        $factory->method('create')->willReturn(new AccountInput());
        $filter = $this->createMock(Date::class);
        $filter->method('filter')->willReturn($filtered);

        return (new AccountInputMapper($factory, $filter))->map(['date_expires' => $posted])->getDateExpires();
    }
}
