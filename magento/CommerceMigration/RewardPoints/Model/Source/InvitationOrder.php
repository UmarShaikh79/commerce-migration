<?php
/**
 * @package CommerceMigration_RewardPoints
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RewardPoints\Model\Source;

use Magento\Framework\Data\OptionSourceInterface;

/**
 * How often an invited customer's orders are rewarded.
 */
class InvitationOrder implements OptionSourceInterface
{
    /**
     * @inheritdoc
     */
    public function toOptionArray()
    {
        return [
            ['value' => '1', 'label' => __('First')],
            ['value' => '*', 'label' => __('Each')],
        ];
    }
}
