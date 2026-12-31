<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Model\Source;

use Magento\Framework\Data\OptionSourceInterface;

/**
 * Which methods a company may use.
 */
class MethodChoice implements OptionSourceInterface
{
    /**
     * @inheritdoc
     */
    public function toOptionArray()
    {
        return [
            ['value' => '0', 'label' => __('B2B Payment/Shipping Methods of the store')],
            ['value' => '1', 'label' => __('All Enabled Methods')],
            ['value' => '2', 'label' => __('Specific Methods')],
        ];
    }
}
