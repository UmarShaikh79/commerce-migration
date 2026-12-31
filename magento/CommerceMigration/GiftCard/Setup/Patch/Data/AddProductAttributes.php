<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Setup\Patch\Data;

use CommerceMigration\GiftCard\Model\Product\Attribute\Backend\Amounts;
use CommerceMigration\GiftCard\Model\Source\CardType;
use Magento\Catalog\Model\Product;
use Magento\Eav\Setup\EavSetup;
use Magento\Eav\Setup\EavSetupFactory;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;

/**
 * Creates the gift card attributes, or takes over the ones a migrated store already has. Values stay.
 */
class AddProductAttributes implements DataPatchInterface
{
    private const TYPE = 'giftcard';
    private const SHARED = ['weight', 'tax_class_id'];

    /** @var EavSetupFactory */
    private EavSetupFactory $setupFactory;

    /** @var ModuleDataSetupInterface */
    private ModuleDataSetupInterface $setup;

    /**
     * Constructor.
     *
     * @param EavSetupFactory $setupFactory
     * @param ModuleDataSetupInterface $setup
     */
    public function __construct(EavSetupFactory $setupFactory, ModuleDataSetupInterface $setup)
    {
        $this->setupFactory = $setupFactory;
        $this->setup = $setup;
    }

    /**
     * Apply the add product attributes.
     *
     * @return $this
     */
    public function apply()
    {
        $eav = $this->setupFactory->create(['setup' => $this->setup]);
        foreach ($this->attributes() as $code => $attribute) {
            $this->add($eav, $code, $attribute);
        }

        foreach (self::SHARED as $code) {
            $this->share($eav, $code);
        }

        return $this;
    }

    /**
     * Get dependencies.
     *
     * @return string[]
     */
    public static function getDependencies()
    {
        return [];
    }

    /**
     * Get aliases.
     *
     * @return string[]
     */
    public function getAliases()
    {
        return [];
    }

    /**
     * Add the add product attributes.
     *
     * @param EavSetup $eav
     * @param string $code
     * @param array<string,mixed> $attribute
     * @return void
     */
    private function add(EavSetup $eav, string $code, array $attribute): void
    {
        if (!$eav->getAttributeId(Product::ENTITY, $code)) {
            $eav->addAttribute(Product::ENTITY, $code, $attribute + [
                'apply_to' => self::TYPE,
                'required' => false,
                'user_defined' => false,
                'global' => 1,
                'visible' => true,
            ]);

            return;
        }

        $eav->updateAttribute(Product::ENTITY, $code, 'source_model', $attribute['source'] ?? null);
        $eav->updateAttribute(Product::ENTITY, $code, 'backend_model', $attribute['backend'] ?? null);
        if (!str_contains($code, 'email_template')) {
            // Commerce hides these from the generic form; this module shows them there.
            $eav->updateAttribute(Product::ENTITY, $code, 'is_visible', 1);
        }
    }

    /**
     * An attribute limited to some product types is opened to gift cards too.
     *
     * @param EavSetup $eav
     * @param string $code
     * @return void
     */
    private function share(EavSetup $eav, string $code): void
    {
        $applyTo = (string) $eav->getAttribute(Product::ENTITY, $code, 'apply_to');
        $types = array_filter(explode(',', $applyTo));
        if ($types === []) {
            return;
        }

        if (in_array(self::TYPE, $types, true)) {
            return;
        }

        $types[] = self::TYPE;
        $eav->updateAttribute(Product::ENTITY, $code, 'apply_to', implode(',', $types));
    }

    /**
     * Attributes the add product attributes.
     *
     * @return array<string, array<string, mixed>>
     */
    private function attributes(): array
    {
        $flag = ['type' => 'int', 'input' => 'text', 'used_in_product_listing' => true];
        $money = ['type' => 'decimal', 'input' => 'price', 'used_in_product_listing' => true];

        return [
            'giftcard_type' => ['type' => 'int', 'input' => 'select', 'label' => 'Card Type',
                'source' => CardType::class, 'used_in_product_listing' => true, 'sort_order' => 10],
            'giftcard_amounts' => $money + ['label' => 'Amounts', 'backend' => Amounts::class, 'sort_order' => 20],
            'allow_open_amount' => ['type' => 'int', 'input' => 'boolean', 'label' => 'Open Amount',
                'used_in_product_listing' => true, 'sort_order' => 30,
                'source' => \Magento\Eav\Model\Entity\Attribute\Source\Boolean::class],
            'open_amount_min' => $money + ['label' => 'Open Amount From', 'sort_order' => 40],
            'open_amount_max' => $money + ['label' => 'Open Amount To', 'sort_order' => 50],
            'is_redeemable' => $flag + ['label' => 'Redeemable'],
            'use_config_is_redeemable' => $flag + ['label' => 'Use Config Redeemable'],
            'lifetime' => $flag + ['label' => 'Lifetime (days)'],
            'use_config_lifetime' => $flag + ['label' => 'Use Config Lifetime'],
            'allow_message' => $flag + ['label' => 'Allow Message'],
            'use_config_allow_message' => $flag + ['label' => 'Use Config Allow Message'],
            'email_template' => ['type' => 'varchar', 'input' => 'text', 'label' => 'Email Template'],
            'use_config_email_template' => $flag + ['label' => 'Use Config Email Template'],
        ];
    }
}
