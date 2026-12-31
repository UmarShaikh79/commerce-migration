<?php
/**
 * @package CommerceMigration_TargetRules
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\TargetRules\Controller\Adminhtml\Manage;

use CommerceMigration\TargetRules\Model\ConditionTypes;
use CommerceMigration\TargetRules\Model\RuleFactory;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Rule\Model\ConditionFactory;

/**
 * The HTML of a condition added in either builder.
 */
class NewConditionHtml extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'CommerceMigration_TargetRules::manage';

    /** @var RuleFactory */
    private RuleFactory $ruleFactory;

    /** @var ConditionFactory */
    private ConditionFactory $conditionFactory;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param RuleFactory $ruleFactory
     * @param ConditionFactory $conditionFactory
     */
    public function __construct(Context $context, RuleFactory $ruleFactory, ConditionFactory $conditionFactory)
    {
        parent::__construct($context);
        $this->ruleFactory = $ruleFactory;
        $this->conditionFactory = $conditionFactory;
    }

    /**
     * @inheritdoc
     */
    public function execute()
    {
        $parts = explode('|', str_replace('-', '/', (string) $this->getRequest()->getParam('type')));
        $result = $this->resultFactory->create(ResultFactory::TYPE_RAW);
        if (!isset(ConditionTypes::MAP[$parts[0]])) {
            return $result->setContents('');
        }

        $condition = $this->conditionFactory->create($parts[0]);
        $condition->setId(preg_replace('/[^0-9\-]/', '', (string) $this->getRequest()->getParam('id')))
            ->setRule($this->ruleFactory->create())
            ->setPrefix($this->getRequest()->getParam('tree') === 'actions' ? 'actions' : 'conditions');
        $condition->setJsFormObject((string) $this->getRequest()->getParam('form'));
        if (isset($parts[1])) {
            $condition->setAttribute($parts[1]);
        }

        return $result->setContents($condition->asHtmlRecursive());
    }
}
