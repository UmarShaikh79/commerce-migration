<?php
/**
 * @package CommerceMigration_RequisitionList
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RequisitionList\Service;

use CommerceMigration\RequisitionList\Data\Line;
use CommerceMigration\RequisitionList\Exception\ListException;
use CommerceMigration\RequisitionList\Service\ListService;
use CommerceMigration\RequisitionList\Service\ProductService;

/**
 * Puts a product on a list by its SKU.
 */
class SkuService
{
    /** @var \CommerceMigration\RequisitionList\Service\ProductService */
    private ProductService $products;

    /** @var \CommerceMigration\RequisitionList\Service\ListService */
    private ListService $lists;

    /**
     * Constructor.
     *
     * @param ProductService $products
     * @param ListService $lists
     */
    public function __construct(
        ProductService $products,
        ListService $lists
    ) {
        $this->products = $products;
        $this->lists = $lists;
    }

    /**
     * Add the sku service.
     *
     * @param int $customerId
     * @param int $listId
     * @param string $sku
     * @param float $qty
     * @return void
     * @throws ListException
     */
    public function add(int $customerId, int $listId, string $sku, float $qty): void
    {
        $product = $this->products->get(trim($sku));
        if ($product->getTypeInstance()->hasRequiredOptions($product)) {
            throw new ListException(__('%1 has options: add it from its product page.', $sku));
        }

        $line = new Line((string) $product->getSku(), $qty, []);
        $this->lists->addItem($customerId, $listId, (int) $product->getId(), $line);
    }
}
