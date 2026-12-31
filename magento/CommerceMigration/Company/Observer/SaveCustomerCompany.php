<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Observer;

use CommerceMigration\Company\Service\CustomerCompanyService;
use Magento\Framework\AuthorizationInterface;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Message\ManagerInterface;

/**
 * The customer is already saved here, so a refused company change is reported, not thrown.
 */
class SaveCustomerCompany implements ObserverInterface
{
    /** @var \CommerceMigration\Company\Service\CustomerCompanyService */
    private CustomerCompanyService $companyService;

    /** @var \Magento\Framework\AuthorizationInterface */
    private AuthorizationInterface $authorization;

    /** @var \Magento\Framework\Message\ManagerInterface */
    private ManagerInterface $messageManager;

    /**
     * Constructor.
     *
     * @param CustomerCompanyService $companyService
     * @param AuthorizationInterface $authorization
     * @param ManagerInterface $messageManager
     */
    public function __construct(
        CustomerCompanyService $companyService,
        AuthorizationInterface $authorization,
        ManagerInterface $messageManager
    ) {
        $this->companyService = $companyService;
        $this->authorization = $authorization;
        $this->messageManager = $messageManager;
    }

    /**
     * Execute.
     *
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer): void
    {
        $posted = $observer->getEvent()->getRequest()->getPostValue('commerce_company');
        if (!is_array($posted)) {
            return;
        }

        if (!$this->authorization->isAllowed('CommerceMigration_Company::save')) {
            return;
        }

        $customerId = (int) $observer->getEvent()->getCustomer()->getId();
        try {
            $this->companyService->change($customerId, (int) ($posted['company_id'] ?? 0));
        } catch (LocalizedException $exception) {
            $this->messageManager->addErrorMessage(__('The company was not changed: %1', $exception->getMessage()));
        }
    }
}
