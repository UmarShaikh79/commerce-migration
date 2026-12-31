<?php
/**
 * @package CommerceMigration_PurchaseOrder
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\PurchaseOrder\Controller\Order;

use CommerceMigration\PurchaseOrder\Controller\AbstractAction;
use CommerceMigration\PurchaseOrder\Service\AccessService;
use CommerceMigration\PurchaseOrder\Service\ReorderService;
use Magento\Customer\Model\Session;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Message\ManagerInterface;
use Psr\Log\LoggerInterface;

/**
 * The products of a purchase order, into the cart again.
 */
class AddToCart extends AbstractAction implements HttpPostActionInterface
{
    /** @var AccessService */
    private AccessService $access;

    /** @var ReorderService */
    private ReorderService $reorder;

    /**
     * Constructor.
     *
     * @param Session $customerSession
     * @param RequestInterface $request
     * @param ResultFactory $resultFactory
     * @param ManagerInterface $messages
     * @param LoggerInterface $logger
     * @param AccessService $access
     * @param ReorderService $reorder
     */
    public function __construct(
        Session $customerSession,
        RequestInterface $request,
        ResultFactory $resultFactory,
        ManagerInterface $messages,
        LoggerInterface $logger,
        AccessService $access,
        ReorderService $reorder
    ) {
        parent::__construct($customerSession, $request, $resultFactory, $messages, $logger);
        $this->access = $access;
        $this->reorder = $reorder;
    }

    /**
     * Act the add to cart.
     *
     * @param int $customerId
     * @return ResultInterface
     */
    protected function act(int $customerId): ResultInterface
    {
        $order = $this->access->visible((int) $this->request->getParam('id'), $customerId);
        foreach ($this->reorder->addToCart($order) as $error) {
            $this->messages->addErrorMessage($error);
        }

        return $this->redirect('checkout/cart');
    }
}
