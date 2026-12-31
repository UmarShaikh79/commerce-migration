<?php
/**
 * @package CommerceMigration_TargetRules
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\TargetRules\ViewModel;

use CommerceMigration\TargetRules\Model\ResourceModel\Rule\CollectionFactory;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * The rows of the rule list.
 */
class RuleList implements ArgumentInterface
{
    /** @var CollectionFactory */
    private CollectionFactory $collections;

    /**
     * Constructor.
     *
     * @param CollectionFactory $collections
     */
    public function __construct(CollectionFactory $collections)
    {
        $this->collections = $collections;
    }

    /**
     * Every rule, by priority.
     *
     * @return \CommerceMigration\TargetRules\Model\Rule[]
     */
    public function getRules(): array
    {
        return $this->collections->create()->setOrder('sort_order', 'ASC')->getItems();
    }

    /**
     * The name of the list a rule is for.
     *
     * @param int $type
     * @return string
     */
    public function getAppliesToLabel(int $type): string
    {
        $labels = [1 => __('Related Products'), 2 => __('Up-sells'), 3 => __('Cross-sells')];

        return (string) ($labels[$type] ?? '');
    }
}
