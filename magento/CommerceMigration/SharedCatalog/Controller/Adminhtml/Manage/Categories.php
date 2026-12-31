<?php
/**
 * @package CommerceMigration_SharedCatalog
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\SharedCatalog\Controller\Adminhtml\Manage;

use CommerceMigration\SharedCatalog\Service\CategoryService;
use Magento\Backend\App\Action\Context;
use Psr\Log\LoggerInterface;

/**
 * Saves which categories the catalog opens.
 */
class Categories extends AbstractChange
{
    /** @var CategoryService */
    private CategoryService $categories;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param LoggerInterface $logger
     * @param CategoryService $categories
     */
    public function __construct(
        Context $context,
        LoggerInterface $logger,
        CategoryService $categories
    ) {
        parent::__construct($context, $logger);
        $this->categories = $categories;
    }

    /**
     * @inheritdoc
     */
    protected function change(int $catalogId): int
    {
        $this->categories->replace($catalogId, $this->ids('categories'));

        return $catalogId;
    }
}
