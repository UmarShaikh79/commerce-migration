<?php
/**
 * @package CommerceMigration_SharedCatalog
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\SharedCatalog\Ui;

use CommerceMigration\SharedCatalog\Model\Config;
use CommerceMigration\SharedCatalog\Model\ResourceModel\Catalog;
use CommerceMigration\SharedCatalog\Model\ResourceModel\ProductItems;
use Magento\Catalog\Model\Locator\LocatorInterface;
use Magento\Ui\DataProvider\Modifier\ModifierInterface;

/**
 * The shared catalogs field of the product form.
 */
class ProductCatalogs implements ModifierInterface
{
    /** @var Config */
    private Config $config;

    /** @var Catalog */
    private Catalog $catalogs;

    /** @var ProductItems */
    private ProductItems $items;

    /** @var LocatorInterface */
    private LocatorInterface $locator;

    /**
     * Constructor.
     *
     * @param Config $config
     * @param Catalog $catalogs
     * @param ProductItems $items
     * @param LocatorInterface $locator
     */
    public function __construct(
        Config $config,
        Catalog $catalogs,
        ProductItems $items,
        LocatorInterface $locator
    ) {
        $this->config = $config;
        $this->catalogs = $catalogs;
        $this->items = $items;
        $this->locator = $locator;
    }

    /**
     * @inheritdoc
     */
    public function modifyData(array $data)
    {
        if (!$this->isShown()) {
            return $data;
        }
        $product = $this->locator->getProduct();
        $groups = $this->items->groupsHolding((string) $product->getSku());
        $chosen = [];
        foreach ($this->catalogs->all() as $catalog) {
            if (in_array((int) $catalog['customer_group_id'], $groups, true)) {
                $chosen[] = (string) $catalog['entity_id'];
            }
        }
        $data[$product->getId()]['product']['shared_catalog'] = $chosen;
        $data[$product->getId()]['product']['shared_catalog_shown'] = '1';

        return $data;
    }

    /**
     * @inheritdoc
     */
    public function modifyMeta(array $meta)
    {
        if (!$this->isShown()) {
            return $meta;
        }
        $options = [];
        foreach ($this->catalogs->all() as $catalog) {
            $options[] = ['value' => (string) $catalog['entity_id'], 'label' => (string) $catalog['name']];
        }
        $meta['shared-catalog'] = [
            'arguments' => ['data' => ['config' => [
                'componentType' => 'fieldset', 'label' => __('Shared Catalogs'), 'collapsible' => true,
                'dataScope' => 'data.product', 'sortOrder' => 90,
            ]]],
            'children' => [
                'shared_catalog' => $this->field('multiselect', 'array', __('Shared Catalogs'), $options),
                'shared_catalog_shown' => $this->field('hidden', 'text', null, []),
            ],
        ];

        return $meta;
    }

    /**
     * Tells whether it is shown.
     *
     * @return bool
     */
    private function isShown(): bool
    {
        return $this->config->isActive() && $this->catalogs->all() !== [];
    }

    /**
     * Field the product catalogs.
     *
     * @param string $element
     * @param string $dataType
     * @param \Magento\Framework\Phrase|null $label
     * @param array<int,array<string,string>> $options
     * @return array<string, mixed>
     */
    private function field(string $element, string $dataType, $label, array $options): array
    {
        $config = ['componentType' => 'field', 'formElement' => $element, 'dataType' => $dataType];
        if ($element === 'hidden') {
            $config['visible'] = false;

            return ['arguments' => ['data' => ['config' => $config]]];
        }
        $config += ['label' => $label, 'options' => $options];
        $config['formElement'] = $element;

        return ['arguments' => ['data' => ['config' => $config]]];
    }
}
