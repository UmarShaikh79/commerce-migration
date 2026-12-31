<?php
/**
 * @package CommerceMigration_SharedCatalog
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\SharedCatalog\Observer;

use CommerceMigration\SharedCatalog\Model\ResourceModel\Catalog;
use CommerceMigration\SharedCatalog\Model\ResourceModel\ProductItems;
use CommerceMigration\SharedCatalog\Service\ProductService;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Puts a saved product into the catalogs chosen on its form, and those it was given a group price for.
 */
class SaveProductCatalogs implements ObserverInterface
{
    /** @var Catalog */
    private Catalog $catalogs;

    /** @var ProductItems */
    private ProductItems $items;

    /** @var ProductService */
    private ProductService $products;

    /**
     * Constructor.
     *
     * @param Catalog $catalogs
     * @param ProductItems $items
     * @param ProductService $products
     */
    public function __construct(
        Catalog $catalogs,
        ProductItems $items,
        ProductService $products
    ) {
        $this->catalogs = $catalogs;
        $this->items = $items;
        $this->products = $products;
    }

    /**
     * React to the event.
     *
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer)
    {
        $product = $observer->getEvent()->getData('product');
        if (!$product->getData('shared_catalog_shown')) {
            return;
        }
        $sku = (string) $product->getSku();
        $chosen = array_map('intval', array_filter((array) $product->getData('shared_catalog')));
        $priced = $this->pricedGroups((array) $product->getData('tier_price'));
        $holding = $this->items->groupsHolding($sku);
        foreach ($this->catalogs->all() as $catalog) {
            $group = (int) $catalog['customer_group_id'];
            $wanted = in_array((int) $catalog['entity_id'], $chosen, true) || in_array($group, $priced, true);
            if ($wanted === in_array($group, $holding, true)) {
                continue;
            }
            $wanted
                ? $this->products->assign((int) $catalog['entity_id'], [$sku])
                : $this->products->unassign((int) $catalog['entity_id'], [$sku]);
        }
    }

    /**
     * Priced groups.
     *
     * @param array<int,array<string,mixed>> $tierPrices
     * @return int[]
     */
    private function pricedGroups(array $tierPrices): array
    {
        $groups = [];
        foreach ($tierPrices as $price) {
            if (!empty($price['delete'])) {
                continue;
            }

            if (empty($price['cust_group'])) {
                continue;
            }

            $groups[] = (int) $price['cust_group'];
        }

        return $groups;
    }
}
