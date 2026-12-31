<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Test\Unit\Service;

use CommerceMigration\GiftCard\Service\AttemptLimiter;
use Magento\Framework\App\CacheInterface;
use PHPUnit\Framework\TestCase;

/**
 * Five wrong codes block a visitor.
 */
class AttemptLimiterTest extends TestCase
{
    public function testBlocksAfterFive(): void
    {
        $store = [];
        $cache = $this->createMock(CacheInterface::class);
        $cache->method('load')->willReturnCallback(static function (string $key) use (&$store) {
            return $store[$key] ?? false;
        });
        $cache->method('save')->willReturnCallback(static function (string $data, string $key) use (&$store) {
            $store[$key] = $data;

            return true;
        });
        $limiter = new AttemptLimiter($cache);
        for ($i = 0; $i < 4; $i++) {
            $limiter->fail(['address']);
        }

        self::assertFalse($limiter->isBlocked(['address']));
        $limiter->fail(['address']);
        self::assertTrue($limiter->isBlocked(['other customer', 'address']));
    }
}
