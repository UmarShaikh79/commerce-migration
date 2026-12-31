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
 * Who may browse a category.
 */
class LandingGrant implements OptionSourceInterface
{
    /**
     * @inheritDoc
     */
    public function toOptionArray()
    {
        return [
            ['value' => 1, 'label' => __('Yes, for Everyone')],
            ['value' => 2, 'label' => __('Yes, for Specified Customer Groups')],
            ['value' => 0, 'label' => __('No, Redirect to Landing Page')],
        ];
    }
}
