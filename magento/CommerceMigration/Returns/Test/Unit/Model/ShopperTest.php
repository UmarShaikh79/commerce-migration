<?php
/**
 * @package CommerceMigration_Returns
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Returns\Test\Unit\Model;

use CommerceMigration\Returns\Data\Rma;
use CommerceMigration\Returns\Model\Config;
use CommerceMigration\Returns\Model\GraphQl\Shopper;
use CommerceMigration\Returns\Model\ResourceModel\Returns;
use Magento\Framework\GraphQl\Exception\GraphQlAuthorizationException;
use Magento\Framework\GraphQl\Exception\GraphQlNoSuchEntityException;
use Magento\Sales\Api\OrderRepositoryInterface;
use PHPUnit\Framework\TestCase;

/**
 * A customer reaches only what is theirs.
 */
class ShopperTest extends TestCase
{
    public function testAnotherCustomersReturnLooksAbsent(): void
    {
        $rma = new Rma(5, '000000005', 1, '000000001', 1, 99, '', 'pending', '2026-01-01 00:00:00');
        $returns = $this->createStub(Returns::class);
        $returns->method('find')->willReturn($rma);
        $this->expectException(GraphQlNoSuchEntityException::class);

        $this->shopper($returns)->rma($this->context(true), 5);
    }

    public function testAGuestIsRefused(): void
    {
        $this->expectException(GraphQlAuthorizationException::class);

        $this->shopper($this->createStub(Returns::class))->id($this->context(false));
    }

    private function shopper(Returns $returns): Shopper
    {
        $config = $this->createStub(Config::class);
        $config->method('isEnabled')->willReturn(true);

        return new Shopper($config, $returns, $this->createStub(OrderRepositoryInterface::class));
    }

    private function context(bool $signedIn): object
    {
        $store = new class {
            public function getId(): int
            {
                return 1;
            }
        };
        $attributes = new class ($signedIn, $store) {
            public function __construct(private bool $signedIn, private object $store)
            {
            }

            public function getIsCustomer(): bool
            {
                return $this->signedIn;
            }

            public function getStore(): object
            {
                return $this->store;
            }
        };

        return new class ($attributes) {
            public function __construct(private object $attributes)
            {
            }

            public function getExtensionAttributes(): object
            {
                return $this->attributes;
            }

            public function getUserId(): int
            {
                return 7;
            }
        };
    }
}
