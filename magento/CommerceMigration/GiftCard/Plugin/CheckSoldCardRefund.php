<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Plugin;

use CommerceMigration\GiftCard\Model\Product\Type\GiftCard;
use CommerceMigration\GiftCard\Service\SoldCardService;
use Magento\Sales\Api\Data\CreditmemoInterface;
use Magento\Sales\Model\Service\CreditmemoService;

/**
 * Refuses a refund before any money moves when a sold card was already used.
 */
class CheckSoldCardRefund
{
    /** @var SoldCardService */
    private SoldCardService $soldCards;

    /**
     * Constructor.
     *
     * @param SoldCardService $soldCards
     */
    public function __construct(SoldCardService $soldCards)
    {
        $this->soldCards = $soldCards;
    }

    /**
     * Runs before refund().
     *
     * @param CreditmemoService $subject
     * @param CreditmemoInterface $creditmemo
     * @param bool $offlineRequested
     * @return void
     */
    public function beforeRefund(CreditmemoService $subject, CreditmemoInterface $creditmemo, $offlineRequested = false)
    {
        foreach ($creditmemo->getAllItems() as $line) {
            $item = $line->getOrderItem();
            if ($item->getProductType() !== GiftCard::CODE) {
                continue;
            }

            if ($line->getQty() <= 0) {
                continue;
            }

            $this->soldCards->assertCanReturn($item, (int) $line->getQty());
        }
    }
}
