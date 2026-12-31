<?php
/**
 * @package CommerceMigration_SharedCatalog
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\SharedCatalog\Controller\Adminhtml\Manage;

use CommerceMigration\SharedCatalog\Service\ProductService;
use Magento\Backend\App\Action\Context;
use Psr\Log\LoggerInterface;

/**
 * Adds, removes or replaces the catalog's products.
 */
class Products extends AbstractChange
{
    /** @var ProductService */
    private ProductService $products;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param LoggerInterface $logger
     * @param ProductService $products
     */
    public function __construct(
        Context $context,
        LoggerInterface $logger,
        ProductService $products
    ) {
        parent::__construct($context, $logger);
        $this->products = $products;
    }

    /**
     * @inheritdoc
     */
    protected function change(int $catalogId): int
    {
        $skus = $this->lines('skus');
        $action = (string) $this->getRequest()->getParam('change');
        if ($action === 'replace') {
            $this->products->replace($catalogId, $skus);

            return $catalogId;
        }
        if ($action === 'remove') {
            $this->products->unassign($catalogId, $skus);

            return $catalogId;
        }
        $this->products->assign($catalogId, $skus);

        return $catalogId;
    }
}
