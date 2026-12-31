<?php
/**
 * @package CommerceMigration_Returns
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Returns\Setup\Patch\Data;

use CommerceMigration\Returns\Model\Product\Returnable;
use Magento\Catalog\Model\Product;
use Magento\Eav\Model\Entity\Attribute\ScopedAttributeInterface;
use Magento\Eav\Setup\EavSetup;
use Magento\Eav\Setup\EavSetupFactory;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;

/**
 * The product field "Enable RMA". A converted store has it already; only its source is pointed here.
 */
class AddReturnableAttribute implements DataPatchInterface
{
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
    public function __construct(
        ModuleDataSetupInterface $setup,
        EavSetupFactory $eavSetupFactory
    ) {
        $this->setup = $setup;
        $this->eavSetupFactory = $eavSetupFactory;
    }

    /**
     * @inheritDoc
     */
    public function apply()
    {
        /** @var EavSetup $eav */
        $eav = $this->eavSetupFactory->create(['setup' => $this->setup]);
        $id = $eav->getAttributeId(Product::ENTITY, 'is_returnable');
        if ($id) {
            $eav->updateAttribute(Product::ENTITY, $id, 'source_model', Returnable::class);
            $eav->updateAttribute(Product::ENTITY, $id, 'frontend_input_renderer', null);

            return $this;
        }

        $eav->addAttribute(Product::ENTITY, 'is_returnable', [
            'type' => 'varchar',
            'input' => 'select',
            'label' => 'Enable RMA',
            'source' => Returnable::class,
            'default' => '2',
            'required' => false,
            'global' => ScopedAttributeInterface::SCOPE_WEBSITE,
            'group' => 'General',
            'user_defined' => false,
            'visible_on_front' => false,
        ]);

        return $this;
    }

    /**
     * @inheritDoc
     */
    public static function getDependencies()
    {
        return [];
    }

    /**
     * @inheritDoc
     */
    public function getAliases()
    {
        return [];
    }
}
