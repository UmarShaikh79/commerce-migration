<?php
/**
 * @package CommerceMigration_TargetRules
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\TargetRules\Model\Source;

use CommerceMigration\TargetRules\Model\Config;
use Magento\Framework\Data\OptionSourceInterface;

/**
 * Choices of the rotation setting.
 */
class Rotation implements OptionSourceInterface
{
    /**
     * The choices.
     *
     * @return array
     */
    public function toOptionArray()
    {
        return [
            ['value' => Config::BY_PRIORITY, 'label' => __('By Priority, Then by ID')],
            ['value' => Config::SHUFFLE, 'label' => __('By Priority, Then Random')],
            ['value' => Config::WEIGHTED_RANDOM, 'label' => __('Weighted Random')],
        ];
    }
}
