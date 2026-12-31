<?php
/**
 * @package CommerceMigration_RequisitionList
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RequisitionList\Controller\Requisition;

use CommerceMigration\RequisitionList\Controller\AbstractListAction;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\ResultFactory;

/**
 * The customer's requisition lists.
 */
class Index extends AbstractListAction implements HttpGetActionInterface
{
    /**
     * @inheritdoc
     */
    public function execute()
    {
        $page = $this->resultFactory->create(ResultFactory::TYPE_PAGE);
        $page->getConfig()->getTitle()->set(__('My Requisition Lists'));

        return $page;
    }
}
