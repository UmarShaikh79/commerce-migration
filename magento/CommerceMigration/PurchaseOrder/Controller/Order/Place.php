<?php
/**
 * @package CommerceMigration_PurchaseOrder
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\PurchaseOrder\Controller\Order;

use CommerceMigration\PurchaseOrder\Controller\AbstractAction;
use CommerceMigration\PurchaseOrder\Exception\PurchaseOrderException;
use CommerceMigration\PurchaseOrder\Service\AccessService;
use CommerceMigration\PurchaseOrder\Service\PlacementService;
use Magento\Customer\Model\Session;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Message\ManagerInterface;
use Psr\Log\LoggerInterface;

/**
 * The buyer places the order of an approved purchase order.
 */
class Place extends AbstractAction implements HttpPostActionInterface
{
    /** @var PlacementService */
    private PlacementService $placement;

    /** @var AccessService */
    private AccessService $access;

    /**
     * Constructor.
     *
     * @param Session $customerSession
     * @param RequestInterface $request
     * @param ResultFactory $resultFactory
     * @param ManagerInterface $messages
     * @param LoggerInterface $logger
     * @param PlacementService $placement
     * @param AccessService $access
     */
    public function __construct(
        Session $customerSession,
        RequestInterface $request,
        ResultFactory $resultFactory,
        ManagerInterface $messages,
        LoggerInterface $logger,
        PlacementService $placement,
        AccessService $access
    ) {
        parent::__construct($customerSession, $request, $resultFactory, $messages, $logger);
        $this->placement = $placement;
        $this->access = $access;
    }

    /**
     * Act the place.
     *
     * @param int $customerId
     * @return ResultInterface
     */
    protected function act(int $customerId): ResultInterface
    {
        $entityId = (int) $this->request->getParam('id');
        $order = $this->access->visible($entityId, $customerId);
        if ((int) $order['creator_id'] !== $customerId) {
            throw new PurchaseOrderException(__('Only the buyer can place this order.'));
        }

        if (!$this->placement->isOffline((string) $order['payment_method'])) {
            $this->placement->openCheckout($entityId, $customerId);
            $this->messages->addSuccessMessage((string) __('Finish the order by paying for it.'));

            return $this->redirect('checkout');
        }

        $this->placement->place($entityId, $customerId);
        $this->messages->addSuccessMessage((string) __('The order was placed.'));

        return $this->redirect('purchaseorders/order/view', ['id' => $entityId]);
    }
}
