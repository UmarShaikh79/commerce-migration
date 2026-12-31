<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Observer;

use CommerceMigration\CompanyCredit\Model\Payment\CompanyCredit;
use CommerceMigration\CompanyCredit\Service\CompanyResolver;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Pay on account is offered only to a member who may use it. Whether the order fits is shown at
 * checkout and checked again when it is placed.
 */
class OfferOnAccount implements ObserverInterface
{
    /** @var \CommerceMigration\CompanyCredit\Service\CompanyResolver */
    private CompanyResolver $resolver;

    /**
     * Constructor.
     *
     * @param CompanyResolver $resolver
     */
    public function __construct(
        CompanyResolver $resolver
    ) {
        $this->resolver = $resolver;
    }

    /**
     * React to the event.
     *
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer)
    {
        $method = $observer->getEvent()->getData('method_instance');
        $result = $observer->getEvent()->getData('result');
        if ($method->getCode() !== CompanyCredit::CODE) {
            return;
        }

        if (!$result->getData('is_available')) {
            return;
        }

        $quote = $observer->getEvent()->getData('quote');
        $companyId = $quote === null ? 0 : $this->resolver->payer((int) $quote->getCustomerId());
        if ($companyId === 0) {
            $result->setData('is_available', false);
        }
    }
}
