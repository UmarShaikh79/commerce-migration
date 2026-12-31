<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Model\Source;

use Magento\Framework\Data\OptionSourceInterface;

/**
 * Where a card is in its life.
 */
class State implements OptionSourceInterface
{
    /**
     * To option array.
     *
     * @return array<int, array{value: int|string, label: string}>
     */
    public function toOptionArray(): array
    {
        return [
            ['value' => 0, 'label' => (string) __('Available')],
            ['value' => 1, 'label' => (string) __('Used')],
            ['value' => 2, 'label' => (string) __('Redeemed')],
            ['value' => 3, 'label' => (string) __('Expired')],
        ];
    }
}
