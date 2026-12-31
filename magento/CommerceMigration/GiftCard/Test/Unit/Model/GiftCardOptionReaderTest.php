<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Test\Unit\Model;

use CommerceMigration\GiftCard\Model\BuyRequest\GiftCardOptionReader;
use PHPUnit\Framework\TestCase;

class GiftCardOptionReaderTest extends TestCase
{
    public function testReadsChosenAndEnteredOptions(): void
    {
        $fields = (new GiftCardOptionReader())->read(
            [base64_encode('giftcard/giftcard_amount/25')],
            [base64_encode('giftcard/giftcard_message') => 'Hi']
        );

        self::assertSame(['giftcard_amount' => '25', 'giftcard_message' => 'Hi'], $fields);
    }

    public function testAnEnteredAmountMeansAnOpenAmount(): void
    {
        $fields = (new GiftCardOptionReader())->read([], [base64_encode('giftcard/custom_giftcard_amount') => '60']);

        self::assertSame(['custom_giftcard_amount' => '60', 'giftcard_amount' => 'custom'], $fields);
    }

    public function testOptionsOfOtherProductTypesAreIgnored(): void
    {
        $fields = (new GiftCardOptionReader())->read(
            [base64_encode('downloadable/1')],
            [base64_encode('giftcard/unknown') => 'x']
        );

        self::assertSame([], $fields);
    }
}
