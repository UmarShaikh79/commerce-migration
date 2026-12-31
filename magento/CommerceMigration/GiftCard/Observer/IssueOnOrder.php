<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Observer;

use CommerceMigration\GiftCard\Service\CardIssueService;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * For stores that make cards as soon as the order is placed. On other stores only invoiced units count.
 */
class IssueOnOrder implements ObserverInterface
{
    /** @var CardIssueService */
    private CardIssueService $issuer;

    /**
     * Constructor.
     *
     * @param CardIssueService $issuer
     */
    public function __construct(CardIssueService $issuer)
    {
        $this->issuer = $issuer;
    }

    /**
     * React to the event.
     *
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer)
    {
        $order = $observer->getEvent()->getData('order');
        $orders = $order ? [$order] : (array) $observer->getEvent()->getData('orders');
        foreach ($orders as $placed) {
            if ($placed->getId()) {
                $this->issuer->issue($placed);
            }
        }
    }
}
