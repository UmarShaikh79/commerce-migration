<?php
/**
 * @package CommerceMigration_Returns
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Returns\Model\GraphQl;

use CommerceMigration\Returns\Data\Rma;
use CommerceMigration\Returns\Model\Config;
use CommerceMigration\Returns\Model\ResourceModel\Returns;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\GraphQl\Exception\GraphQlAuthorizationException;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Exception\GraphQlNoSuchEntityException;
use Magento\GraphQl\Model\Query\ContextInterface;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Api\OrderRepositoryInterface;

/**
 * What the signed in customer may see: their own orders and returns, while returns are switched on.
 */
class Shopper
{
    private Config $config;

    private Returns $returns;

    private OrderRepositoryInterface $orders;

    public function __construct(Config $config, Returns $returns, OrderRepositoryInterface $orders)
    {
        $this->config = $config;
        $this->returns = $returns;
        $this->orders = $orders;
    }

    /**
     * @param ContextInterface $context
     * @return int The customer's number.
     * @throws GraphQlAuthorizationException
     * @throws GraphQlInputException
     */
    public function id($context): int
    {
        if (!$context->getExtensionAttributes()->getIsCustomer()) {
            throw new GraphQlAuthorizationException(__('The current customer isn\'t authorized.'));
        }

        if (!$this->config->isEnabled((int) $context->getExtensionAttributes()->getStore()->getId())) {
            throw new GraphQlInputException(__('Returns are not switched on.'));
        }

        return (int) $context->getUserId();
    }

    /**
     * @throws GraphQlNoSuchEntityException
     */
    public function rma($context, int $returnId): Rma
    {
        $customerId = $this->id($context);
        $rma = $this->returns->find($returnId);
        if ($rma === null || $rma->customerId !== $customerId) {
            throw new GraphQlNoSuchEntityException(__('There is no such return.'));
        }

        return $rma;
    }

    /**
     * @throws GraphQlNoSuchEntityException
     */
    public function order($context, int $orderId): OrderInterface
    {
        $customerId = $this->id($context);
        try {
            $order = $this->orders->get($orderId);
        } catch (NoSuchEntityException $exception) {
            $order = null;
        }

        if ($order === null || (int) $order->getCustomerId() !== $customerId) {
            throw new GraphQlNoSuchEntityException(__('There is no such order.'));
        }

        return $order;
    }
}
