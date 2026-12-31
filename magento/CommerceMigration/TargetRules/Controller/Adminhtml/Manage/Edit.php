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
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Registry;

/**
 * The form of one rule.
 */
class Edit extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'CommerceMigration_TargetRules::manage';

    /** @var RuleFactory */
    private RuleFactory $ruleFactory;

    /** @var RuleResource */
    private RuleResource $rules;

    /** @var Registry */
    private Registry $registry;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param RuleFactory $ruleFactory
     * @param RuleResource $rules
     * @param Registry $registry
     */
    public function __construct(Context $context, RuleFactory $ruleFactory, RuleResource $rules, Registry $registry)
    {
        parent::__construct($context);
        $this->ruleFactory = $ruleFactory;
        $this->rules = $rules;
        $this->registry = $registry;
    }

    /**
     * @inheritdoc
     */
    public function execute()
    {
        $id = (int) $this->getRequest()->getParam('id');
        $rule = $this->ruleFactory->create();
        if ($id) {
            $this->rules->load($rule, $id);
        }

        if ($id) {
            if (!$rule->getId()) {
                $this->messageManager->addErrorMessage(__('The rule no longer exists.'));

                return $this->resultFactory->create(ResultFactory::TYPE_REDIRECT)->setPath('*/*/');
            }
        }

        $this->registry->register('commerce_rule', $rule);
        $page = $this->resultFactory->create(ResultFactory::TYPE_PAGE);
        $page->getConfig()->getTitle()->prepend($id ? (string) $rule->getData('name') : __('New Related Product Rule'));

        return $page;
    }
}
