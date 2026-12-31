<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Test\Unit\Validator;

use CommerceMigration\GiftCard\Data\Purchase;
use CommerceMigration\GiftCard\Exception\PurchaseException;
use CommerceMigration\GiftCard\Model\ProductSettings;
use CommerceMigration\GiftCard\Validator\PurchaseValidator;
use Magento\Catalog\Model\Product;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Framework\Validator\EmailAddress;
use PHPUnit\Framework\TestCase;

class PurchaseValidatorTest extends TestCase
{
    public function testListedAmountIsTaken(): void
    {
        $this->assertSame(25.0, $this->validate(['giftcard_amount' => '25']));
    }

    public function testAmountNotOnTheListIsRefused(): void
    {
        $this->expectException(PurchaseException::class);
        $this->validate(['giftcard_amount' => '26']);
    }

    public function testTypedAmountIsTurnedIntoBaseCurrency(): void
    {
        $this->assertSame(20.0, $this->validate(['giftcard_amount' => 'custom', 'custom_giftcard_amount' => '40']));
    }

    public function testTypedAmountAboveTheMaximumIsRefused(): void
    {
        $this->expectException(PurchaseException::class);
        $this->validate(['giftcard_amount' => 'custom', 'custom_giftcard_amount' => '500']);
    }

    public function testRecipientIsRequired(): void
    {
        $this->expectException(PurchaseException::class);
        $this->validate(['giftcard_amount' => '25', 'giftcard_recipient_name' => '']);
    }

    private function validate(array $values): float
    {
        $settings = $this->createMock(ProductSettings::class);
        $settings->method('amounts')->willReturn([25.0, 50.0]);
        $settings->method('isOpenAmount')->willReturn(true);
        $settings->method('openMinimum')->willReturn(10.0);
        $settings->method('openMaximum')->willReturn(100.0);
        $currency = $this->createMock(PriceCurrencyInterface::class);
        $currency->method('convert')->willReturn(2.0);
        $email = $this->createMock(EmailAddress::class);
        $email->method('isValid')->willReturn(true);
        $product = $this->createMock(Product::class);
        $purchase = new Purchase($values + [
            'giftcard_sender_name' => 'A',
            'giftcard_recipient_name' => 'B',
        ]);

        return (new PurchaseValidator($settings, $currency, $email))->validate($product, $purchase);
    }
}
