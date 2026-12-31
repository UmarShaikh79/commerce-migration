<?php
/**
 * @package CommerceMigration_CustomerSegments
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CustomerSegments\Controller\Adminhtml\Manage;

use CommerceMigration\CustomerSegments\Model\SegmentFactory;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Rule\Model\ConditionFactory;
use Magento\Rule\Model\Condition\AbstractCondition;

/**
 * The HTML of a condition added in the builder.
 */
class NewConditionHtml extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'CommerceMigration_CustomerSegments::manage';

    /** @var SegmentFactory */
    private SegmentFactory $segmentFactory;

    /** @var ConditionFactory */
    private ConditionFactory $conditionFactory;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param SegmentFactory $segmentFactory
     * @param ConditionFactory $conditionFactory
     */
    public function __construct(
        Context $context,
        SegmentFactory $segmentFactory,
        ConditionFactory $conditionFactory
    ) {
        parent::__construct($context);
        $this->segmentFactory = $segmentFactory;
        $this->conditionFactory = $conditionFactory;
    }

    /**
     * @inheritdoc
     */
    public function execute()
    {
        $parts = explode('|', str_replace('-', '/', (string) $this->getRequest()->getParam('type')));
        $id = preg_replace('/[^0-9\-]/', '', (string) $this->getRequest()->getParam('id'));
        $result = $this->resultFactory->create(ResultFactory::TYPE_RAW);
        try {
            $condition = $this->conditionFactory->create($parts[0]);
        } catch (\InvalidArgumentException $exception) {
            return $result->setContents('');
        }

        $condition->setId($id)->setRule($this->segmentFactory->create())->setPrefix('conditions');
        $condition->setJsFormObject((string) $this->getRequest()->getParam('form'));
        if (isset($parts[1])) {
            $condition->setAttribute($parts[1]);
        }

        return $result->setContents($condition instanceof AbstractCondition ? $condition->asHtmlRecursive() : '');
    }
}
