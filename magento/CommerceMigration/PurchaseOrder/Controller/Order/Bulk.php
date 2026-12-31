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
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Message\ManagerInterface;
use Psr\Log\LoggerInterface;

/**
 * Approve or reject several purchase orders at once.
 */
class Bulk extends AbstractAction implements HttpPostActionInterface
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
     * Act the bulk.
     *
     * @param int $customerId
     * @return ResultInterface
     */
    protected function act(int $customerId): ResultInterface
    {
        $reject = (string) $this->request->getParam('decision') === 'reject';
        $done = 0;
        foreach ((array) $this->request->getParam('ids') as $entityId) {
            try {
                $this->decide((int) $entityId, $customerId, $reject);

                $done++;
            } catch (LocalizedException $exception) {
                $this->messages->addErrorMessage($exception->getMessage());
            }
        }

        $this->messages->addSuccessMessage((string) __('%1 purchase order(s) were handled.', $done));

        return $this->redirect('purchaseorders/index/index', ['tab' => 'approval']);
    }

    /**
     * Approves or rejects one order.
     *
     * @param int $entityId
     * @param int $customerId
     * @param bool $reject
     * @return void
     */
    private function decide(int $entityId, int $customerId, bool $reject): void
    {
        if ($reject) {
            $this->decisions->reject($entityId, $customerId);

            return;
        }

        $this->decisions->approve($entityId, $customerId);
    }
}
