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
use CommerceMigration\RequisitionList\Mapper\OptionsMapper;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Catalog\Model\Product;

/**
 * Puts a product chosen on the product page, or a cart line, into a list.
 */
class AddService
{
    /** @var \CommerceMigration\RequisitionList\Service\ProductService */
    private ProductService $products;

    /** @var \CommerceMigration\RequisitionList\Service\ListService */
    private ListService $lists;

    /** @var \CommerceMigration\RequisitionList\Mapper\OptionsMapper */
    private OptionsMapper $mapper;

    /** @var Json */
    private Json $json;

    /**
     * Constructor.
     *
     * @param ProductService $products
     * @param ListService $lists
     * @param OptionsMapper $mapper
     * @param Json $json
     */
    public function __construct(
        ProductService $products,
        ListService $lists,
        OptionsMapper $mapper,
        Json $json
    ) {
        $this->json = $json;
        $this->products = $products;
        $this->lists = $lists;
        $this->mapper = $mapper;
    }

    /**
     * A grouped product becomes one item for each of its products with a quantity.
     *
     * @param int $customerId
     * @param int $listId
     * @param Product $product
     * @param array<string,mixed> $request
     * @return void
     * @throws ListException
     */
    public function add(int $customerId, int $listId, Product $product, array $request = []): void
    {
        $candidates = $this->products->prepare($product, $request);
        if ($product->getTypeId() === 'grouped') {
            $this->addGrouped($customerId, $listId, $candidates);

            return;
        }

        $sku = (string) $product->getData('sku');
        $qty = (float) ($request['qty'] ?? 1);
        $choices = $this->mapper->choices($this->completed($candidates[0], $request));
        $line = new Line($sku, $qty, $choices);
        $this->lists->addItem($customerId, $listId, (int) $product->getId(), $line);
    }

    /**
     * Each chosen product of a group.
     *
     * @param int $customerId
     * @param int $listId
     * @param Product[] $candidates
     * @return void
     * @throws ListException
     */
    private function addGrouped(int $customerId, int $listId, array $candidates): void
    {
        foreach ($candidates as $candidate) {
            $sku = (string) $candidate->getData('sku');
            $line = new Line($sku, (float) $candidate->getCartQty());
            $this->lists->addItem($customerId, $listId, (int) $candidate->getId(), $line);
        }
    }

    /**
     * The request with what the product type added to it, such as an uploaded file of a custom option.
     *
     * @param Product $candidate
     * @param array<string,mixed> $request
     * @return array<string, mixed>
     */
    public function completed(Product $candidate, array $request): array
    {
        $option = $candidate->getCustomOption('info_buyRequest');
        if (!$option) {
            return $request;
        }

        $stored = $this->json->unserialize((string) $option->getValue());

        return is_array($stored) ? $stored + $request : $request;
    }
}
