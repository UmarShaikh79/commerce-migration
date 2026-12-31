<?php
/**
 * @package CommerceMigration_StoreCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\StoreCredit\Observer;

use CommerceMigration\StoreCredit\Model\ResourceModel\Balance;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Balances of a website that is deleted stay, and keep saying which currency they are in.
 */
class SetCurrencyOfDeletedWebsite implements ObserverInterface
{
    /** @var Balance */
    private Balance $balances;

    /**
     * Constructor.
     *
     * @param Balance $balances
     */
    public function __construct(Balance $balances)
    {
        $this->balances = $balances;
    }

    /**
     * @inheritdoc
     */
    public function execute(Observer $observer)
    {
        $website = $observer->getEvent()->getData('website');
        $this->balances->setCurrency((int) $website->getId(), (string) $website->getBaseCurrencyCode());
    }
}
