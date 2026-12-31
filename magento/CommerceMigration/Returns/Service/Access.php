<?php
/**
 * @package CommerceMigration_Returns
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Returns\Service;

use CommerceMigration\Returns\Data\Rma;
use CommerceMigration\Returns\Model\ResourceModel\Returns;
use Magento\Customer\Model\Session;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Registry;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Api\OrderRepositoryInterface;

/**
 * Which order and which returns the visitor may see: a signed-in customer their own, a guest those of the
 * order they proved to be theirs.
 */
class Access
{
    /** @var Session */
    private Session $session;

    /** @var Registry */
    private Registry $registry;

    /** @var OrderRepositoryInterface */
    private OrderRepositoryInterface $orders;

    /** @var Returns */
    private Returns $returns;

    /**
     * Constructor.
     *
     * @param Session $session
     * @param Registry $registry
     * @param OrderRepositoryInterface $orders
     * @param Returns $returns
     */
    public function __construct(
        Session $session,
        Registry $registry,
        OrderRepositoryInterface $orders,
        Returns $returns
    ) {
        $this->session = $session;
        $this->registry = $registry;
        $this->orders = $orders;
        $this->returns = $returns;
    }

    /**
     * Whether the visitor is not signed in.
     *
     * @return bool
     */
    public function isGuest(): bool
    {
        return !$this->session->isLoggedIn();
    }

    /**
     * The order, when it is the visitor's.
     *
     * @param int $orderId 0 for a guest means their order.
     * @return OrderInterface|null
     */
    public function order(int $orderId): ?OrderInterface
    {
        if ($this->isGuest()) {
            $order = $this->registry->registry('current_order');

            return $order && in_array($orderId, [0, (int) $order->getEntityId()], true) ? $order : null;
        }

        try {
            $order = $this->orders->get($orderId);
        } catch (NoSuchEntityException $exception) {
            return null;
        }

        return (int) $order->getCustomerId() === (int) $this->session->getCustomerId() ? $order : null;
    }

    /**
     * A return, when it is the visitor's.
     *
     * @param int $returnId
     * @return Rma|null
     */
    public function rma(int $returnId): ?Rma
    {
        $rma = $this->returns->find($returnId);
        if ($rma === null) {
            return null;
        }

        if ($this->isGuest()) {
            return $this->order($rma->orderId) === null ? null : $rma;
        }

        return $rma->customerId === (int) $this->session->getCustomerId() ? $rma : null;
    }

    /**
     * The visitor's returns.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listed(): array
    {
        if ($this->isGuest()) {
            $order = $this->order(0);

            return $order === null ? [] : $this->returns->listed(['order_id' => (int) $order->getEntityId()]);
        }

        return $this->returns->listed(['customer_id' => (int) $this->session->getCustomerId()]);
    }
}
