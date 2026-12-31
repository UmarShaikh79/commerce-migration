<?php
/**
 * @package CommerceMigration_SharedCatalog
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\SharedCatalog\Controller\Adminhtml\Manage;

use CommerceMigration\SharedCatalog\Service\CatalogService;
use Magento\Backend\App\Action\Context;
use Psr\Log\LoggerInterface;

/**
 * Removes a custom catalog.
 */
class Delete extends AbstractChange
{
    /** @var CatalogService */
    private CatalogService $catalogs;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param LoggerInterface $logger
     * @param CatalogService $catalogs
     */
    public function __construct(
        Context $context,
        LoggerInterface $logger,
        CatalogService $catalogs
    ) {
        parent::__construct($context, $logger);
        $this->catalogs = $catalogs;
    }

    /**
     * @inheritdoc
     */
    protected function change(int $catalogId): int
    {
        $this->catalogs->delete($catalogId);

        return 0;
    }
}
