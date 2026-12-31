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

/**
 * A product is, or is not, in the cart or wish list.
 */
class ProductList extends AbstractCombine implements SegmentConditionInterface
{
    /** @var ProductAttribute */
    private ProductAttribute $productAttribute;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Facts $facts
     * @param ProductAttribute $productAttribute
     * @param array $data
     */
    public function __construct(Context $context, Facts $facts, ProductAttribute $productAttribute, array $data = [])
    {
        $this->productAttribute = $productAttribute;
        parent::__construct($context, $facts, $data);
    }

    public const TYPE = ConditionTypes::PREFIX . 'Product\\Combine\\ListCombine';

    protected const INITIAL_VALUE = 'shopping_cart';

    /**
     * Choices of the value.
     *
     * @return $this
     */
    public function loadValueOptions()
    {
        $this->setValueOption(['shopping_cart' => __('Shopping Cart'), 'wishlist' => __('Wish List')]);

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
     * Operator labels.
     *
     * @return $this
     */
    public function loadOperatorOptions()
    {
        $this->setOperatorOption(['==' => __('found'), '!=' => __('not found')]);

        return $this;
    }

    /**
     * What can be added inside.
     *
     * @return array
     */
    public function getNewChildSelectOptions()
    {
        return array_merge(parent::getNewChildSelectOptions(), [
            $this->option(ConditionTypes::PREFIX . 'Uptodate', 'Up To Date'),
            $this->option(ConditionTypes::PREFIX . 'Daterange', 'Date Range'),
            ['value' => $this->productAttributes(), 'label' => __('Product Attribute')],
        ]);
    }

    /**
     * Menu entries of the product attributes.
     *
     * @return array
     */
    private function productAttributes(): array
    {
        $attribute = clone $this->productAttribute;
        $options = [];
        foreach ($attribute->loadAttributeOptions()->getAttributeOption() as $code => $label) {
            $options[] = ['value' => ConditionTypes::PREFIX . 'Product\\Attributes' . '|' . $code, 'label' => $label];
        }

        return $options;
    }

    /**
     * The sentence of the builder.
     *
     * @return string
     */
    public function asHtml()
    {
        return $this->getTypeElementHtml() . __(
            'If Product is %1 in the %2 with %3 of these Conditions match:',
            $this->getOperatorElementHtml(),
            $this->getValueElementHtml(),
            $this->getAggregatorElement()->getHtml()
        ) . $this->getRemoveLinkHtml();
    }

    /**
     * Is it met.
     *
     * @param Subject $subject
     * @return bool
     */
    public function isMet(Subject $subject): bool
    {
        $found = $this->getValue() === 'wishlist'
            ? $this->facts->hasWishlistItem($subject, $this->filters($subject, 'item.added_at'))
            : $this->facts->hasCartItem($subject, $this->filters($subject, 'item.created_at'));

        return $this->getOperator() === '!=' ? !$found : $found;
    }

    /**
     * Events that may change the answer.
     *
     * @return string[]
     */
    protected function getOwnEvents(): array
    {
        return [$this->getValue() === 'wishlist' ? 'wishlist_items_renewed' : 'checkout_cart_save_after'];
    }
}
