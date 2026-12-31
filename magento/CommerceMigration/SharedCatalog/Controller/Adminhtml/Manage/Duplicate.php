<?php
/**
 * @package CommerceMigration_SharedCatalog
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\SharedCatalog\Controller\Adminhtml\Manage;

use CommerceMigration\SharedCatalog\Api\Data\SharedCatalogInterfaceFactory;
use CommerceMigration\SharedCatalog\Service\CatalogService;
use Magento\Backend\App\Action\Context;
use Psr\Log\LoggerInterface;

/**
 * Copies a catalog under a new name.
 */
class Duplicate extends AbstractChange
{
    /** @var CatalogService */
    private CatalogService $catalogs;

    /** @var SharedCatalogInterfaceFactory */
    private SharedCatalogInterfaceFactory $factory;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param LoggerInterface $logger
     * @param CatalogService $catalogs
     * @param SharedCatalogInterfaceFactory $factory
     */
    public function __construct(
        Context $context,
        LoggerInterface $logger,
        CatalogService $catalogs,
        SharedCatalogInterfaceFactory $factory
    ) {
        parent::__construct($context, $logger);
        $this->catalogs = $catalogs;
        $this->factory = $factory;
    }

    /**
     * @inheritdoc
     */
    protected function change(int $catalogId): int
    {
        $data = $this->factory->create();
        $data->setName((string) $this->getRequest()->getParam('name'));

        return $this->catalogs->duplicate($catalogId, $data);
    }
}
