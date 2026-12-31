<?php
/**
 * @package CommerceMigration_StoreCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\StoreCredit\Plugin;

use Magento\Sales\Api\Data\OrderExtensionFactory;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Api\Data\OrderSearchResultInterface;
use Magento\Sales\Api\OrderRepositoryInterface;

/**
 * Shows the store credit amounts of an order in the API.
 */
class ShowOrderAmounts
{
    /** @var OrderExtensionFactory */
    private OrderExtensionFactory $factory;

    /**
     * Constructor.
     *
     * @param OrderExtensionFactory $factory
     */
    public function __construct(OrderExtensionFactory $factory)
    {
        $this->factory = $factory;
    }

    /**
     * Runs after get().
     *
     * @param OrderRepositoryInterface $subject
     * @param OrderInterface $result
     * @return OrderInterface
     */
    public function afterGet(OrderRepositoryInterface $subject, OrderInterface $result)
    {
        $this->attach($result);

        return $result;
    }

    /**
     * Runs after getList().
     *
     * @param OrderRepositoryInterface $subject
     * @param OrderSearchResultInterface $result
     * @return OrderSearchResultInterface
     */
    public function afterGetList(OrderRepositoryInterface $subject, OrderSearchResultInterface $result)
    {
        foreach ($result->getItems() as $item) {
            $this->attach($item);
        }

        return $result;
    }

    /**
     * Attach the show order amounts.
     *
     * @param OrderInterface $document
     * @return void
     */
    private function attach(OrderInterface $document): void
    {
        $extension = $document->getExtensionAttributes() ?: $this->factory->create();
        $extension->setBaseCustomerBalanceAmount($this->amount($document, 'base_customer_balance_amount'));
        $extension->setCustomerBalanceAmount($this->amount($document, 'customer_balance_amount'));
        $extension->setBaseCustomerBalanceInvoiced($this->amount($document, 'base_customer_balance_invoiced'));
        $extension->setCustomerBalanceInvoiced($this->amount($document, 'customer_balance_invoiced'));
        $extension->setBaseCustomerBalanceRefunded($this->amount($document, 'base_customer_balance_refunded'));
        $extension->setCustomerBalanceRefunded($this->amount($document, 'customer_balance_refunded'));
        $extension->setBaseCustomerBalanceTotalRefunded($this->amount($document, 'bs_customer_bal_total_refunded'));
        $extension->setCustomerBalanceTotalRefunded($this->amount($document, 'customer_bal_total_refunded'));
        $document->setExtensionAttributes($extension);
    }

    /**
     * An amount that was never set stays empty.
     *
     * @param OrderInterface $order
     * @param string $column
     * @return float|null
     */
    private function amount(OrderInterface $order, string $column): ?float
    {
        $value = $order->getData($column);

        return $value === null ? null : (float) $value;
    }
}
