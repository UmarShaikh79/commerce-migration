<?php
/**
 * @package CommerceMigration_TargetRules
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\TargetRules\Setup\Patch\Data;

use Magento\Catalog\Model\Product;
use Magento\Eav\Model\Entity\Attribute\ScopedAttributeInterface;
use Magento\Eav\Setup\EavSetupFactory;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;

/**
 * The product's own position settings. A migrated store already has them.
 */
class AddPositionAttributes implements DataPatchInterface
{
    private const ATTRIBUTES = [
        'related_tgtr_position_limit' => 'Related Rule Based Positions',
        'related_tgtr_position_behavior' => 'Related Position Behavior',
        'upsell_tgtr_position_limit' => 'Up-sell Rule Based Positions',
        'upsell_tgtr_position_behavior' => 'Up-sell Position Behavior',
    ];

    /** @var ModuleDataSetupInterface */
    private ModuleDataSetupInterface $setup;

    /** @var EavSetupFactory */
    private EavSetupFactory $eavSetupFactory;

    /**
     * Constructor.
     *
     * @param ModuleDataSetupInterface $setup
     * @param EavSetupFactory $eavSetupFactory
     */
    public function __construct(ModuleDataSetupInterface $setup, EavSetupFactory $eavSetupFactory)
    {
        $this->setup = $setup;
        $this->eavSetupFactory = $eavSetupFactory;
    }

    /**
     * Add the attributes that are missing.
     *
     * @return $this
     */
    public function apply()
    {
        $eav = $this->eavSetupFactory->create(['setup' => $this->setup]);
        foreach (self::ATTRIBUTES as $code => $label) {
            if ($eav->getAttributeId(Product::ENTITY, $code)) {
                continue;
            }

            $eav->addAttribute(Product::ENTITY, $code, [
                'label' => $label,
                'type' => 'int',
                'input' => 'text',
                'global' => ScopedAttributeInterface::SCOPE_GLOBAL,
                'visible' => false,
                'required' => false,
                'user_defined' => false,
            ]);
        }

        return $this;
    }

    /**
     * No earlier patches.
     *
     * @return array
     */
    public static function getDependencies()
    {
        return [];
    }

    /**
     * No former names.
     *
     * @return array
     */
    public function getAliases()
    {
        return [];
    }
}
