<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Test\Unit\Validator;

use CommerceMigration\GiftCard\Api\Data\AccountInterface;
use CommerceMigration\GiftCard\Validator\RedemptionValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Which cards can pay.
 */
class RedemptionValidatorTest extends TestCase
{
    /**
     * Cases.
     *
     * @return array<string, array{array<string, mixed>, bool}>
     */
    public static function cardCases(): array
    {
        return [
            'good' => [[], true],
            'expires today' => [['getDateExpires' => '2030-01-02'], true],
            'expired' => [['getDateExpires' => '2030-01-01'], false],
            'switched off' => [['getStatus' => 0], false],
            'other website' => [['getWebsiteId' => 2], false],
            'empty' => [['getBalance' => 0.0], false],
            'redeemed' => [['getState' => 2], false],
        ];
    }

    #[DataProvider('cardCases')]
    public function testCard(array $changes, bool $usable): void
    {
        $values = $changes + ['getStatus' => 1, 'getState' => 0, 'getWebsiteId' => 1, 'getBalance' => 5.0,
            'getDateExpires' => null];
        $account = $this->createMock(AccountInterface::class);
        foreach ($values as $method => $value) {
            $account->method($method)->willReturn($value);
        }

        self::assertSame($usable, (new RedemptionValidator())->validate($account, 1, '2030-01-02') === '');
    }
}
