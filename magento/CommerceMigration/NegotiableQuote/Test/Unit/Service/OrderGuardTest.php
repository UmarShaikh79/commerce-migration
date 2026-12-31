<?php
/**
 * @package CommerceMigration_NegotiableQuote
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\NegotiableQuote\Test\Unit\Service;

use CommerceMigration\NegotiableQuote\Exception\QuoteException;
use CommerceMigration\NegotiableQuote\Model\ResourceModel\Quotes;
use CommerceMigration\NegotiableQuote\Model\Status;
use CommerceMigration\NegotiableQuote\Service\ExpirationService;
use CommerceMigration\NegotiableQuote\Service\ItemEditor;
use CommerceMigration\NegotiableQuote\Service\OrderGuard;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Quote\Model\Quote;
use PHPUnit\Framework\TestCase;

/**
 * An order must match what was agreed.
 */
class OrderGuardTest extends TestCase
{
    public function testAllowsTheAgreedQuantitiesOnly(): void
    {
        $this->guard(Status::OFFERED, [5 => 2.0])->check($this->createStub(Quote::class));
        $this->expectException(QuoteException::class);
        $this->guard(Status::OFFERED, [5 => 3.0])->check($this->createStub(Quote::class));
    }

    public function testRefusesAQuoteTheStoreStillHas(): void
    {
        $this->expectException(QuoteException::class);
        $this->guard(Status::RETURNED, [5 => 2.0])->check($this->createStub(Quote::class));
    }

    private function guard(string $status, array $inCart): OrderGuard
    {
        $quotes = $this->createStub(Quotes::class);
        $quotes->method('find')->willReturn(
            ['status' => $status, 'negotiated_price_type' => 1, 'snapshot' => '{"quantities":{"5":2}}']
        );
        $editor = $this->createStub(ItemEditor::class);
        $editor->method('quantities')->willReturn($inCart);
        $json = new Json();

        return new OrderGuard($quotes, new Status(), $this->createStub(ExpirationService::class), $editor, $json);
    }
}
