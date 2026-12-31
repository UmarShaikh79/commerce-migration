<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Model\Source;

use Magento\Eav\Model\Entity\Attribute\Source\AbstractSource;

/**
 * What a gift card product is, as the stored number.
 */
class CardType extends AbstractSource
{
    public const VIRTUAL = 0;
    public const PHYSICAL = 1;
    public const COMBINED = 2;

    /**
     * Get all options.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAllOptions(): array
    {
        return [
            ['value' => self::VIRTUAL, 'label' => __('Virtual')],
            ['value' => self::PHYSICAL, 'label' => __('Physical')],
            ['value' => self::COMBINED, 'label' => __('Combined')],
        ];
    }
}
