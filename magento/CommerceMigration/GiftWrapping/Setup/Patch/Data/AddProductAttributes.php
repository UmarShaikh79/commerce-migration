<?php
/**
 * @package CommerceMigration_GiftWrapping
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftWrapping\Setup\Patch\Data;

use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\Product\Attribute\Backend\Boolean as BooleanBackend;
use Magento\Catalog\Model\Product\Attribute\Backend\Price;
use Magento\Catalog\Model\Product\Attribute\Source\Boolean;
use Magento\Eav\Model\Entity\Attribute\ScopedAttributeInterface;
use Magento\Eav\Setup\EavSetup;
use Magento\Eav\Setup\EavSetupFactory;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;

/**
 * Adds the two product fields, unless the database already has them from Commerce.
 */
class AddProductAttributes implements DataPatchInterface
{
    private const TYPES = 'simple,configurable,bundle,grouped';

    /** @var ModuleDataSetupInterface */
    private ModuleDataSetupInterface $setup;

    /** @var EavSetupFactory */
    private EavSetupFactory $eavFactory;

    /**
     * Constructor.
     *
     * @param ModuleDataSetupInterface $setup
     * @param EavSetupFactory $eavFactory
     */
    public function __construct(ModuleDataSetupInterface $setup, EavSetupFactory $eavFactory)
    {
        $this->setup = $setup;
        $this->eavFactory = $eavFactory;
    }

    /**
     * @inheritDoc
     */
    public function apply()
    {
        $eav = $this->eavFactory->create(['setup' => $this->setup]);
        $this->add($eav, 'gift_wrapping_available', [
            'type' => 'int',
            'label' => 'Allow Gift Wrapping',
            'input' => 'select',
            'source' => Boolean::class,
            'backend' => BooleanBackend::class,
            'global' => ScopedAttributeInterface::SCOPE_STORE,
            'input_renderer' => null,
            'sort_order' => 70,
        ]);
        $this->add($eav, 'gift_wrapping_price', [
            'type' => 'decimal',
            'label' => 'Price for Gift Wrapping',
            'input' => 'price',
            'backend' => Price::class,
            'global' => ScopedAttributeInterface::SCOPE_WEBSITE,
            'sort_order' => 80,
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

    /**
     * Adds one field in the "Gift Options" group.
     *
     * @param EavSetup $eav
     * @param string $code
     * @param array<string,mixed> $definition
     * @return void
     */
    private function add(EavSetup $eav, string $code, array $definition): void
    {
        if ($eav->getAttributeId(Product::ENTITY, $code)) {
            return;
        }

        $eav->addAttribute(Product::ENTITY, $code, $definition + [
            'group' => 'Gift Options',
            'required' => false,
            'user_defined' => false,
            'visible' => true,
            'used_in_product_listing' => true,
            'apply_to' => self::TYPES,
        ]);
    }
}
