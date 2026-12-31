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
 * Choices of the position setting.
 */
class Position implements OptionSourceInterface
{
    /**
     * The choices.
     *
     * @return array
     */
    public function toOptionArray()
    {
        return [
            ['value' => Config::BOTH, 'label' => __('Both Selected and Rule-Based')],
            ['value' => Config::SELECTED_ONLY, 'label' => __('Selected Only')],
            ['value' => Config::RULES_ONLY, 'label' => __('Rule-Based Only')],
        ];
    }
}
