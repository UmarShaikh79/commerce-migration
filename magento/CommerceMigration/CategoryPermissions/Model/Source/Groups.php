<?php
/**
 * @package CommerceMigration_CategoryPermissions
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CategoryPermissions\Model\Source;

use Magento\Customer\Model\ResourceModel\Group\CollectionFactory;
use Magento\Framework\Data\OptionSourceInterface;

/**
 * Every customer group, guests included.
 */
class Groups implements OptionSourceInterface
{
    /** @var CollectionFactory */
    private CollectionFactory $groups;

    /**
     * Constructor.
     *
     * @param CollectionFactory $groups
     */
    public function __construct(
        CollectionFactory $groups
    ) {
        $this->groups = $groups;
    }

    /**
     * @inheritDoc
     */
    public function toOptionArray()
    {
        $options = [];
        foreach ($this->groups->create() as $group) {
            $options[] = ['value' => (string) $group->getId(), 'label' => $group->getCode()];
        }

        return $options;
    }
}
