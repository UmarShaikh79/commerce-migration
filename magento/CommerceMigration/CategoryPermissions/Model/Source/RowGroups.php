<?php
/**
 * @package CommerceMigration_CategoryPermissions
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CategoryPermissions\Model\Source;

use Magento\Framework\Data\OptionSourceInterface;

/**
 * The customer groups of a permission row.
 */
class RowGroups implements OptionSourceInterface
{
    /** @var Groups */
    private Groups $groups;

    /**
     * Constructor.
     *
     * @param Groups $groups
     */
    public function __construct(
        Groups $groups
    ) {
        $this->groups = $groups;
    }

    /**
     * @inheritDoc
     */
    public function toOptionArray()
    {
        return array_merge([['value' => '-1', 'label' => __('All Customer Groups')]], $this->groups->toOptionArray());
    }
}
