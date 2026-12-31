<?php
/**
 * @package CommerceMigration_PurchaseOrder
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\PurchaseOrder\Controller\Rule;

use CommerceMigration\PurchaseOrder\Controller\AbstractAction;
use CommerceMigration\PurchaseOrder\Service\RuleService;
use Magento\Customer\Model\Session;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Message\ManagerInterface;
use Psr\Log\LoggerInterface;

/**
 * Delete an approval rule.
 */
class Delete extends AbstractAction implements HttpPostActionInterface
{
    /** @var RuleService */
    private RuleService $rules;

    /**
     * Constructor.
     *
     * @param Session $customerSession
     * @param RequestInterface $request
     * @param ResultFactory $resultFactory
     * @param ManagerInterface $messages
     * @param LoggerInterface $logger
     * @param RuleService $rules
     */
    public function __construct(
        Session $customerSession,
        RequestInterface $request,
        ResultFactory $resultFactory,
        ManagerInterface $messages,
        LoggerInterface $logger,
        RuleService $rules
    ) {
        parent::__construct($customerSession, $request, $resultFactory, $messages, $logger);
        $this->rules = $rules;
    }

    /**
     * Act the delete.
     *
     * @param int $customerId
     * @return ResultInterface
     */
    protected function act(int $customerId): ResultInterface
    {
        $this->rules->delete($customerId, (int) $this->request->getParam('rule_id'));
        $this->messages->addSuccessMessage((string) __('The approval rule was deleted.'));

        return $this->redirect('purchaseorders/index/index', ['tab' => 'rules']);
    }
}
