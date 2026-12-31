<?php
/**
 * @package CommerceMigration_NegotiableQuote
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\NegotiableQuote\Test\Unit\Service;

use CommerceMigration\NegotiableQuote\Model\Config;
use CommerceMigration\NegotiableQuote\Model\ResourceModel\Quotes;
use CommerceMigration\NegotiableQuote\Model\Status;
use CommerceMigration\NegotiableQuote\Service\ExpirationService;
use CommerceMigration\NegotiableQuote\Service\Mailer;
use PHPUnit\Framework\TestCase;

/**
 * A quote waiting for the store gets more time; any other expires.
 */
class ExpirationServiceTest extends TestCase
{
    public function testExtendsOrExpiresByStatus(): void
    {
        $quotes = $this->createStub(Quotes::class);
        $quotes->method('overdue')->willReturn([
            ['quote_id' => 1, 'status' => Status::RETURNED],
            ['quote_id' => 2, 'status' => Status::OFFERED],
        ]);
        $quotes->method('find')->willReturn(['store_id' => 1]);
        $changes = [];
        $quotes->method('update')->willReturnCallback(function (int $id, array $values) use (&$changes): void {
            $changes[$id] = $values;
        });
        $config = $this->createStub(Config::class);
        $config->method('expirationPeriod')->willReturn('+30 day');

        (new ExpirationService($config, $quotes, new Status(), $this->createStub(Mailer::class)))->expire();

        self::assertGreaterThan(gmdate('Y-m-d'), $changes[1]['expiration_period']);
        self::assertArrayNotHasKey('status', $changes[1]);
        self::assertSame(Status::EXPIRED, $changes[2]['status']);
    }
}
