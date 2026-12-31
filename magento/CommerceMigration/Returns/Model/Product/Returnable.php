<?php
/**
 * @package CommerceMigration_Returns
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Returns\Model\Product;

use Magento\Eav\Model\Entity\Attribute\Source\AbstractSource;

/**
 * Choices of the product field "Enable RMA", with Commerce's values.
 */
class Returnable extends AbstractSource
{
    /**
     * @inheritDoc
     */
    public function getAllOptions()
    {
        return [
            ['value' => 2, 'label' => __('Use config')],
            ['value' => 1, 'label' => __('Yes')],
            ['value' => 0, 'label' => __('No')],
        ];
    }
}
