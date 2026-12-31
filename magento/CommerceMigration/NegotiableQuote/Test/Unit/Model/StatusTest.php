<?php
/**
 * @package CommerceMigration_NegotiableQuote
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\NegotiableQuote\Test\Unit\Model;

use CommerceMigration\NegotiableQuote\Model\Status;
use PHPUnit\Framework\TestCase;

/**
 * What each side may do in each status.
 */
class StatusTest extends TestCase
{
    public function testTheBuyerWaitsWhileTheStoreHasTheQuote(): void
    {
        $status = new Status();

        self::assertFalse($status->buyerMay(Status::SEND, Status::RETURNED));
        self::assertFalse($status->buyerMay(Status::CHECKOUT, Status::PROCESSING_BY_ADMIN));
        self::assertTrue($status->buyerMay(Status::CHECKOUT, Status::OFFERED));
        self::assertFalse($status->buyerMay(Status::DELETE, Status::ORDERED));
    }

    public function testTheStoreCannotSendAnOfferTwice(): void
    {
        $status = new Status();

        self::assertTrue($status->sellerMay(Status::SEND, Status::RETURNED));
        self::assertFalse($status->sellerMay(Status::SEND, Status::OFFERED));
        self::assertFalse($status->sellerMay(Status::DECLINE, Status::CLOSED));
    }
}
