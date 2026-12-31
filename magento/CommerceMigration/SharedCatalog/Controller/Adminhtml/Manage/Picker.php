<?php
/**
 * @package CommerceMigration_SharedCatalog
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\SharedCatalog\Controller\Adminhtml\Manage;

use CommerceMigration\SharedCatalog\Block\Adminhtml\ProductPicker;
use Magento\Backend\App\Action;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultFactory;

/**
 * The product grid of one catalog. The grid posts back here when it is filtered, sorted or paged.
 */
class Picker extends Action implements HttpGetActionInterface, HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Magento_SharedCatalog::manage';

    /**
     * @inheritdoc
     */
    public function execute()
    {
        if ($this->getRequest()->getParam('isAjax')) {
            $layout = $this->resultFactory->create(ResultFactory::TYPE_LAYOUT)->getLayout();
            $html = $layout->createBlock(ProductPicker::class, 'commerce.sharedcatalog.picker')->toHtml();

            return $this->resultFactory->create(ResultFactory::TYPE_RAW)->setContents($html);
        }
        $page = $this->resultFactory->create(ResultFactory::TYPE_PAGE);
        $page->getConfig()->getTitle()->prepend(__('Choose Products'));

        return $page;
    }
}
