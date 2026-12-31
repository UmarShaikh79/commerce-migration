<?php
/**
 * @package CommerceMigration_DynamicBlocks
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\DynamicBlocks\Model\Source;

use CommerceMigration\DynamicBlocks\Model\ResourceModel\Banners;
use Magento\Framework\Data\OptionSourceInterface;

/**
 * Catalog price rules, for a multi-select.
 */
class CatalogRules implements OptionSourceInterface
{
    /** @var Banners */
    private Banners $banners;

    /**
     * Constructor.
     *
     * @param Banners $banners
     */
    public function __construct(Banners $banners)
    {
        $this->banners = $banners;
    }

    /**
     * @inheritdoc
     */
    public function toOptionArray()
    {
        $options = [];
        foreach ($this->banners->ruleNames('catalogrule') as $value => $label) {
            $options[] = ['value' => $value, 'label' => __($label)];
        }

        return $options;
    }
}
