<?php
/**
 * @package CommerceMigration_SharedCatalog
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\SharedCatalog\Controller\Adminhtml\Manage;

use CommerceMigration\SharedCatalog\Model\ResourceModel\ProductItems;
use CommerceMigration\SharedCatalog\Service\ProductService;
use Magento\Backend\App\Action\Context;
use Psr\Log\LoggerInterface;

/**
 * Adds or removes the products ticked in the grid.
 */
class Pick extends AbstractChange
{
    /** @var ProductService */
    private ProductService $products;

    /** @var ProductItems */
    private ProductItems $items;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param LoggerInterface $logger
     * @param ProductService $products
     * @param ProductItems $items
     */
    public function __construct(
        Context $context,
        LoggerInterface $logger,
        ProductService $products,
        ProductItems $items
    ) {
        parent::__construct($context, $logger);
        $this->products = $products;
        $this->items = $items;
    }

    /**
     * @inheritdoc
     */
    protected function change(int $catalogId): int
    {
        $chosen = $this->getRequest()->getParam('products', '');
        $ids = is_array($chosen) ? $chosen : explode(',', (string) $chosen);
        $skus = $this->items->skusOf(array_values(array_filter(array_map('intval', $ids))));
        if ($this->getRequest()->getParam('change') === 'remove') {
            $this->products->unassign($catalogId, $skus);

            return $catalogId;
        }
        $this->products->assign($catalogId, $skus);

        return $catalogId;
    }
}
