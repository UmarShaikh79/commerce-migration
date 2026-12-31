<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Service;

use Magento\Framework\DataObject;
use Magento\Framework\Event\ManagerInterface;

/**
 * Hands gift card money to store credit. The module works without store credit: nothing then takes it.
 */
class StoreCreditGateway
{
    public const REFUNDED = 'refunded';
    public const REVERTED = 'reverted';
    public const REDEEMED = 'redeemed';
    public const EVENT = 'commerce_giftcard_to_store_credit';

    /** @var ManagerInterface */
    private ManagerInterface $events;

    /**
     * Constructor.
     *
     * @param ManagerInterface $events
     */
    public function __construct(ManagerInterface $events)
    {
        $this->events = $events;
    }

    /**
     * Credit the store credit gateway.
     *
     * @param int $customerId
     * @param int $websiteId
     * @param float $baseAmount
     * @param string $reason One of the constants above.
     * @param string $info
     * @return bool Whether store credit took the money.
     */
    public function credit(int $customerId, int $websiteId, float $baseAmount, string $reason, string $info): bool
    {
        $transfer = new DataObject([
            'customer_id' => $customerId,
            'website_id' => $websiteId,
            'amount' => $baseAmount,
            'reason' => $reason,
            'info' => $info,
            'taken' => false,
        ]);
        $this->events->dispatch(self::EVENT, ['transfer' => $transfer]);

        return (bool) $transfer->getData('taken');
    }
}
