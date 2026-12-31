<?php
/**
 * @package CommerceMigration_SharedCatalog
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\SharedCatalog\Controller\Adminhtml\Manage;

use CommerceMigration\SharedCatalog\Service\CompanyAssignService;
use Magento\Backend\App\Action\Context;
use Psr\Log\LoggerInterface;

/**
 * Saves which companies buy from the catalog.
 */
class Companies extends AbstractChange
{
    /** @var CompanyAssignService */
    private CompanyAssignService $companies;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param LoggerInterface $logger
     * @param CompanyAssignService $companies
     */
    public function __construct(
        Context $context,
        LoggerInterface $logger,
        CompanyAssignService $companies
    ) {
        parent::__construct($context, $logger);
        $this->companies = $companies;
    }

    /**
     * @inheritdoc
     */
    protected function change(int $catalogId): int
    {
        $chosen = $this->ids('companies');
        $current = $this->companies->assigned($catalogId);
        $this->companies->assign($catalogId, array_values(array_diff($chosen, $current)));
        $this->companies->unassign($catalogId, array_values(array_diff($current, $chosen)));

        return $catalogId;
    }
}
