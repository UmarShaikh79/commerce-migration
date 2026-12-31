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
 * Characters a code is made of.
 */
class CodeFormat implements OptionSourceInterface
{
    /**
     * To option array.
     *
     * @return array<int, array{value: int|string, label: string}>
     */
    public function toOptionArray(): array
    {
        return [
            ['value' => 'alphanum', 'label' => (string) __('Alphanumeric')],
            ['value' => 'alpha', 'label' => (string) __('Alphabetical')],
            ['value' => 'num', 'label' => (string) __('Numeric')],
        ];
    }
}
