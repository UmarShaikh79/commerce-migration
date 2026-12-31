<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Model\Source;

use Magento\Customer\Api\GroupManagementInterface;
use Magento\Framework\Data\OptionSourceInterface;

/**
 * Customer groups a company can use. Guests cannot belong to a company, so their group is left out.
 */
class CustomerGroup implements OptionSourceInterface
{
    /** @var \Magento\Customer\Api\GroupManagementInterface */
    private GroupManagementInterface $groupManagement;

    /**
     * Constructor.
     *
     * @param GroupManagementInterface $groupManagement
     */
    public function __construct(GroupManagementInterface $groupManagement)
    {
        $this->groupManagement = $groupManagement;
    }

    /**
     * To option array.
     *
     * @return array<int, array{value: string, label: string}>
     */
    public function toOptionArray(): array
    {
        $options = [];
        foreach ($this->groupManagement->getLoggedInGroups() as $group) {
            $options[] = ['value' => (string) $group->getId(), 'label' => (string) $group->getCode()];
        }

        return $options;
    }
}
