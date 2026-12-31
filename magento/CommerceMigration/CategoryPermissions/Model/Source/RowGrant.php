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
 * What a category says about one grant.
 */
class RowGrant implements OptionSourceInterface
{
    /**
     * @inheritDoc
     */
    public function toOptionArray()
    {
        return [
            ['value' => 0, 'label' => __('Use Parent')],
            ['value' => -1, 'label' => __('Allow')],
            ['value' => -2, 'label' => __('Deny')],
        ];
    }
}
