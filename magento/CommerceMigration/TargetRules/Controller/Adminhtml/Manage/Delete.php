<?php
/**
 * @package CommerceMigration_TargetRules
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\TargetRules\Controller\Adminhtml\Manage;

use CommerceMigration\TargetRules\Model\ResourceModel\Rule as RuleResource;
use CommerceMigration\TargetRules\Model\RuleFactory;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultFactory;

/**
 * Removes a rule.
 */
class Delete extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'CommerceMigration_TargetRules::manage';

    /** @var RuleFactory */
    private RuleFactory $ruleFactory;

    /** @var RuleResource */
    private RuleResource $rules;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param RuleFactory $ruleFactory
     * @param RuleResource $rules
     */
    public function __construct(Context $context, RuleFactory $ruleFactory, RuleResource $rules)
    {
        parent::__construct($context);
        $this->ruleFactory = $ruleFactory;
        $this->rules = $rules;
    }

    /**
     * @inheritdoc
     */
    public function execute()
    {
        $rule = $this->ruleFactory->create();
        $this->rules->load($rule, (int) $this->getRequest()->getParam('id'));
        if ($rule->getId()) {
            $this->rules->delete($rule);
            $this->messageManager->addSuccessMessage(__('The rule has been deleted.'));
        }

        return $this->resultFactory->create(ResultFactory::TYPE_REDIRECT)->setPath('*/*/');
    }
}
