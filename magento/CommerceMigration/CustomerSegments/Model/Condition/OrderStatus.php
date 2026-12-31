<?php
/**
 * @package CommerceMigration_CustomerSegments
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CustomerSegments\Model\Condition;

use CommerceMigration\CustomerSegments\Data\Subject;
use CommerceMigration\CustomerSegments\Model\ConditionTypes;
use CommerceMigration\CustomerSegments\Model\ResourceModel\Facts;
use Magento\Rule\Model\Condition\Context;
use Magento\Sales\Model\Order\Config;

/**
 * Only orders with a status.
 */
class OrderStatus extends AbstractCondition implements FilterInterface
{
    public const TYPE = ConditionTypes::PREFIX . 'Order\\Status';

    /** @var mixed */
    protected $_inputType = 'select';

    /** @var Config */
    private Config $config;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Facts $facts
     * @param Config $config
     * @param array $data
     */
    public function __construct(Context $context, Facts $facts, Config $config, array $data = [])
    {
        $this->config = $config;
        parent::__construct($context, $facts, $data);
    }

    /**
     * Choices of the value.
     *
     * @return $this
     */
    public function loadValueOptions()
    {
        $this->setValueOption(array_merge(['any' => __('Any')], $this->config->getStatuses()));

        return $this;
    }

    /**
     * Kind of form field.
     *
     * @return string
     */
    public function getValueElementType()
    {
        return 'select';
    }

    /**
     * The row of the builder.
     *
     * @return string
     */
    public function asHtml()
    {
        return $this->sentence('Order Status %1 %2');
    }

    /**
     * The filter.
     *
     * @param Subject $subject
     * @param string $dateField
     * @return string|null
     */
    public function getFilter(Subject $subject, string $dateField): ?string
    {
        if ($this->getValue() === 'any') {
            return null;
        }

        return $this->facts->condition('sales_order.status', (string) $this->getOperator(), $this->getValue());
    }

    /**
     * Events that may change the answer.
     *
     * @return string[]
     */
    public function getEvents(): array
    {
        return ['sales_order_save_commit_after'];
    }
}
