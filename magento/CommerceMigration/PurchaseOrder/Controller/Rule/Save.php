<?php
/**
 * @package CommerceMigration_PurchaseOrder
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\PurchaseOrder\Controller\Rule;

use CommerceMigration\PurchaseOrder\Controller\AbstractAction;
use CommerceMigration\PurchaseOrder\Mapper\RuleMapper;
use CommerceMigration\PurchaseOrder\Service\RuleService;
use Magento\Customer\Model\Session;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Message\ManagerInterface;
use Psr\Log\LoggerInterface;

/**
 * Add or change an approval rule.
 */
class Save extends AbstractAction implements HttpPostActionInterface
{
    /** @var RuleService */
    private RuleService $rules;

    /** @var RuleMapper */
    private RuleMapper $mapper;

    /**
     * Constructor.
     *
     * @param Session $customerSession
     * @param RequestInterface $request
     * @param ResultFactory $resultFactory
     * @param ManagerInterface $messages
     * @param LoggerInterface $logger
     * @param RuleService $rules
     * @param RuleMapper $mapper
     */
    public function __construct(
        Session $customerSession,
        RequestInterface $request,
        ResultFactory $resultFactory,
        ManagerInterface $messages,
        LoggerInterface $logger,
        RuleService $rules,
        RuleMapper $mapper
    ) {
        parent::__construct($customerSession, $request, $resultFactory, $messages, $logger);
        $this->rules = $rules;
        $this->mapper = $mapper;
    }

    /**
     * Act the save.
     *
     * @param int $customerId
     * @return ResultInterface
     */
    protected function act(int $customerId): ResultInterface
    {
        $edit = $this->mapper->fromRequest((array) $this->request->getParams());
        $this->rules->save($customerId, (int) $this->request->getParam('rule_id'), $edit);
        $this->messages->addSuccessMessage((string) __('The approval rule was saved.'));

        return $this->redirect('purchaseorders/index/index', ['tab' => 'rules']);
    }
}
