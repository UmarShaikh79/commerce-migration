<?php
/**
 * @package CommerceMigration_NegotiableQuote
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\NegotiableQuote\Test\Unit\Service;

use CommerceMigration\NegotiableQuote\Data\QuoteEdit;
use CommerceMigration\NegotiableQuote\Data\Terms;
use CommerceMigration\NegotiableQuote\Exception\QuoteException;
use CommerceMigration\NegotiableQuote\Model\ResourceModel\Quotes;
use CommerceMigration\NegotiableQuote\Model\Status;
use CommerceMigration\NegotiableQuote\Service\AttachmentService;
use CommerceMigration\NegotiableQuote\Service\ExpirationService;
use CommerceMigration\NegotiableQuote\Service\ItemEditor;
use CommerceMigration\NegotiableQuote\Service\Mailer;
use CommerceMigration\NegotiableQuote\Service\OfferPricer;
use CommerceMigration\NegotiableQuote\Service\SellerService;
use Magento\Quote\Api\CartRepositoryInterface;
use PHPUnit\Framework\TestCase;

/**
 * What the store may not do.
 */
class SellerServiceTest extends TestCase
{
    public function testRefusesAnOfferOnAFinishedQuote(): void
    {
        $this->expectException(QuoteException::class);
        $this->service(Status::ORDERED)->save(1, 1, new Terms(), new QuoteEdit(), true);
    }

    public function testRefusesAnExpiryDateInThePast(): void
    {
        $this->expectException(QuoteException::class);
        $this->service(Status::RETURNED)->save(1, 1, new Terms(1, 10, '2000-01-01'), new QuoteEdit(), true);
    }

    private function service(string $status): SellerService
    {
        $quotes = $this->createStub(Quotes::class);
        $quotes->method('find')->willReturn(['quote_id' => 1, 'status' => $status]);

        return new SellerService(
            $quotes,
            new Status(),
            $this->createStub(ItemEditor::class),
            $this->createStub(OfferPricer::class),
            $this->createStub(AttachmentService::class),
            $this->createStub(ExpirationService::class),
            $this->createStub(Mailer::class),
            $this->createStub(CartRepositoryInterface::class)
        );
    }
}
