<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Plugin;

use CommerceMigration\Company\Model\ResourceModel\CompanyNames;
use Magento\Sales\Api\Data\OrderExtensionFactory;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Api\Data\OrderSearchResultInterface;
use Magento\Sales\Api\OrderRepositoryInterface;

/**
 * Orders read through the API carry company_order_attributes, as with Commerce.
 */
class AddOrderCompany
{
    /** @var CompanyNames */
    private CompanyNames $names;

    /** @var OrderExtensionFactory */
    private OrderExtensionFactory $extensionFactory;

    /** @var \CommerceMigration\Company\Data\OrderCompanyFactory */
    private \CommerceMigration\Company\Data\OrderCompanyFactory $companyFactory;

    /**
     * Constructor.
     *
     * @param CompanyNames $names
     * @param OrderExtensionFactory $extensionFactory
     * @param \CommerceMigration\Company\Data\OrderCompanyFactory $companyFactory
     */
    public function __construct(
        CompanyNames $names,
        OrderExtensionFactory $extensionFactory,
        \CommerceMigration\Company\Data\OrderCompanyFactory $companyFactory
    ) {
        $this->names = $names;
        $this->extensionFactory = $extensionFactory;
        $this->companyFactory = $companyFactory;
    }

    /**
     * Runs after get().
     *
     * @param OrderRepositoryInterface $subject
     * @param OrderInterface $order
     * @return OrderInterface
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function afterGet(OrderRepositoryInterface $subject, OrderInterface $order)
    {
        $this->add($order);

        return $order;
    }

    /**
     * Runs after getList().
     *
     * @param OrderRepositoryInterface $subject
     * @param OrderSearchResultInterface $result
     * @return OrderSearchResultInterface
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function afterGetList(OrderRepositoryInterface $subject, OrderSearchResultInterface $result)
    {
        foreach ($result->getItems() as $order) {
            $this->add($order);
        }

        return $result;
    }

    /**
     * Add the add order company.
     *
     * @param OrderInterface $order
     * @return void
     */
    private function add(OrderInterface $order): void
    {
        $row = $this->names->ofOrder((int) $order->getEntityId());
        if ($row === null) {
            return;
        }

        $company = $this->companyFactory->create();
        $company->setOrderId((int) $order->getEntityId());
        $company->setCompanyId((int) $row['company_id']);
        $company->setCompanyName((string) $row['company_name']);
        $extension = $order->getExtensionAttributes() ?: $this->extensionFactory->create();
        $extension->setCompanyOrderAttributes($company);
        $order->setExtensionAttributes($extension);
    }
}
