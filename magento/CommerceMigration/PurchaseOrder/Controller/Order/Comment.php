<?php
/**
 * @package CommerceMigration_PurchaseOrder
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\PurchaseOrder\Controller\Order;

use CommerceMigration\PurchaseOrder\Controller\AbstractAction;
use CommerceMigration\PurchaseOrder\Service\DecisionService;
use Magento\Customer\Model\Session;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Message\ManagerInterface;
use Psr\Log\LoggerInterface;

/**
 * Comment on a purchase order.
 */
class Comment extends AbstractAction implements HttpPostActionInterface
{
    /** @var DecisionService */
    private DecisionService $decisions;

    /**
     * Constructor.
     *
     * @param Session $customerSession
     * @param RequestInterface $request
     * @param ResultFactory $resultFactory
     * @param ManagerInterface $messages
     * @param LoggerInterface $logger
     * @param DecisionService $decisions
     */
    public function __construct(
        Session $customerSession,
        RequestInterface $request,
        ResultFactory $resultFactory,
        ManagerInterface $messages,
        LoggerInterface $logger,
        DecisionService $decisions
    ) {
        parent::__construct($customerSession, $request, $resultFactory, $messages, $logger);
        $this->decisions = $decisions;
    }

    /**
     * Act the comment.
     *
     * @param int $customerId
     * @return ResultInterface
     */
    protected function act(int $customerId): ResultInterface
    {
        $entityId = (int) $this->request->getParam('id');
        $this->decisions->comment($entityId, $customerId, (string) $this->request->getParam('comment'));
        $this->messages->addSuccessMessage((string) __('Your comment was added.'));

        return $this->redirect('purchaseorders/order/view', ['id' => $entityId]);
    }
}
