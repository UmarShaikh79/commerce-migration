<?php
/**
 * @package CommerceMigration_PurchaseOrder
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\PurchaseOrder\Controller\Rule;

use CommerceMigration\PurchaseOrder\Controller\AbstractAction;
use CommerceMigration\PurchaseOrder\Exception\PurchaseOrderException;
use CommerceMigration\PurchaseOrder\Service\RuleService;
use Magento\Customer\Model\Session;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Message\ManagerInterface;
use Psr\Log\LoggerInterface;

/**
 * The form of an approval rule.
 */
class Edit extends AbstractAction implements HttpGetActionInterface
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
     * Act the edit.
     *
     * @param int $customerId
     * @return ResultInterface
     */
    protected function act(int $customerId): ResultInterface
    {
        if (!$this->rules->mayView($customerId)) {
            throw new PurchaseOrderException(__('You are not allowed to see approval rules.'));
        }

        return $this->resultFactory->create(ResultFactory::TYPE_PAGE);
    }
}
