<?php
/**
 * @package CommerceMigration_CmsHierarchy
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CmsHierarchy\Controller\Adminhtml\Manage;

use CommerceMigration\CmsHierarchy\Model\Config;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\ResultFactory;

/**
 * The page with the tree editor.
 */
class Index extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'Magento_VersionsCms::hierarchy';

    /** @var Config */
    private Config $config;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Config $config
     */
    public function __construct(Context $context, Config $config)
    {
        parent::__construct($context);
        $this->config = $config;
    }

    /**
     * Shows the editor, or the dashboard when the page tree is switched off.
     *
     * @return \Magento\Framework\Controller\ResultInterface
     */
    public function execute()
    {
        if (!$this->config->isEnabled()) {
            return $this->resultRedirectFactory->create()->setPath('adminhtml/dashboard');
        }

        $page = $this->resultFactory->create(ResultFactory::TYPE_PAGE);
        $page->setActiveMenu('Magento_VersionsCms::versionscms_page_hierarchy');
        $page->getConfig()->getTitle()->prepend(__('Hierarchy'));

        return $page;
    }
}
