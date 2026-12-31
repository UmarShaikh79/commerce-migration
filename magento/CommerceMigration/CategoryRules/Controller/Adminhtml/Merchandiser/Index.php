<?php
/**
 * @package CommerceMigration_CategoryRules
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CategoryRules\Controller\Adminhtml\Merchandiser;

use Magento\Backend\App\Action;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\ResultFactory;

/**
 * The merchandiser screen.
 */
class Index extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'CommerceMigration_CategoryRules::manage';

    /**
     * @inheritdoc
     */
    public function execute()
    {
        $page = $this->resultFactory->create(ResultFactory::TYPE_PAGE);
        $page->setActiveMenu('CommerceMigration_CategoryRules::merchandiser');
        $page->getConfig()->getTitle()->prepend(__('Merchandiser'));

        return $page;
    }
}
