<?php
/**
 * @package CommerceMigration_CustomerSegments
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CustomerSegments\Model\Condition;

use CommerceMigration\CustomerSegments\Model\ConditionTypes;
use CommerceMigration\CustomerSegments\Model\ResourceModel\Segment as SegmentResource;
use CommerceMigration\CustomerSegments\Service\MembershipService;
use Magento\Framework\Model\AbstractModel;
use Magento\Rule\Model\Condition\AbstractCondition;
use Magento\Rule\Model\Condition\Context;
use Magento\Store\Model\StoreManagerInterface;

/**
 * The cart price rule condition "customer is in a segment".
 */
class SegmentCondition extends AbstractCondition
{
    public const TYPE = ConditionTypes::PREFIX . 'Segment';

    /** @var mixed */
    protected $_inputType = 'multiselect';

    /** @var mixed A list of ids is compared, so a customer in several segments still matches any of them. */
    protected $_arrayInputTypes = ['multiselect'];

    /** @var MembershipService */
    private MembershipService $membership;

    /** @var StoreManagerInterface */
    private StoreManagerInterface $storeManager;

    /** @var SegmentResource */
    private SegmentResource $segments;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param MembershipService $membership
     * @param StoreManagerInterface $storeManager
     * @param SegmentResource $segments
     * @param array $data
     */
    public function __construct(
        Context $context,
        MembershipService $membership,
        StoreManagerInterface $storeManager,
        SegmentResource $segments,
        array $data = []
    ) {
        $this->membership = $membership;
        $this->storeManager = $storeManager;
        $this->segments = $segments;
        parent::__construct($context, $data);
        $this->setType(self::TYPE);
    }

    /**
     * Operators of a list of segments.
     *
     * @return array
     */
    public function getDefaultOperatorInputByType()
    {
        return ['multiselect' => ['==', '!=', '()', '!()']];
    }

    /**
     * Operator labels.
     *
     * @return $this
     */
    public function loadOperatorOptions()
    {
        $this->setOperatorOption([
            '==' => __('matches'),
            '!=' => __('does not match'),
            '()' => __('is one of'),
            '!()' => __('is not one of'),
        ]);

        return $this;
    }

    /**
     * Kind of form field.
     *
     * @return string
     */
    public function getValueElementType()
    {
        return 'multiselect';
    }

    /**
     * The segments to choose from.
     *
     * @return array
     */
    public function getValueSelectOptions()
    {
        $options = [];
        foreach ($this->segments->all() as $segment) {
            $options[] = ['value' => $segment['segment_id'], 'label' => $segment['name']];
        }

        return $options;
    }

    /**
     * Stored as ids separated by commas, or as a list from the form.
     *
     * @return array
     */
    public function getValueParsed()
    {
        $value = $this->getData('value');

        return is_array($value) ? $value : array_map('trim', explode(',', (string) $value));
    }

    /**
     * The row of the builder.
     *
     * @return string
     */
    public function asHtml()
    {
        return $this->getTypeElementHtml() . __(
            'If Customer Segment %1 %2',
            $this->getOperatorElementHtml(),
            $this->getValueElementHtml()
        ) . $this->getRemoveLinkHtml();
    }

    /**
     * Is the owner of the cart in the segments.
     *
     * @param AbstractModel $model
     * @return bool
     */
    public function validate(AbstractModel $model)
    {
        $quote = $model->getQuote() ?: $model;
        $store = $this->storeManager->getStore($quote->getStoreId() ?: null);
        $ids = $this->membership->idsFor((int) $quote->getCustomerId(), (int) $store->getWebsiteId());

        return $this->validateAttribute(array_map('strval', $ids));
    }
}
