<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Observer;

use CommerceMigration\CompanyCredit\Model\ResourceModel\Credit;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Keeps the history of a deleted customer without naming them.
 */
class ForgetCustomer implements ObserverInterface
{
    /** @var Credit */
    private Credit $resource;

    /**
     * Constructor.
     *
     * @param Credit $resource
     */
    public function __construct(
        Credit $resource
    ) {
        $this->resource = $resource;
    }

    /**
     * Execute.
     *
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer)
    {
        $customer = $observer->getEvent()->getData('customer');
        $this->resource->forgetCustomer((int) $customer->getId());
    }
}
