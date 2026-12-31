<?php
/**
 * @package CommerceMigration_DynamicBlocks
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\DynamicBlocks\Controller\Adminhtml\Manage;

use CommerceMigration\DynamicBlocks\Model\ResourceModel\Banners;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\ResultFactory;

/**
 * The form of one block.
 */
class Edit extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'CommerceMigration_DynamicBlocks::manage';

    /** @var Banners */
    private Banners $banners;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Banners $banners
     */
    public function __construct(
        Context $context,
        Banners $banners
    ) {
        parent::__construct($context);
        $this->banners = $banners;
    }

    /**
     * @inheritdoc
     */
    public function execute()
    {
        $bannerId = (int) $this->getRequest()->getParam('id');
        $row = $bannerId ? $this->banners->row($bannerId) : [];
        if ($bannerId) {
            if ($row === []) {
                $this->messageManager->addErrorMessage((string) __('This dynamic block does not exist.'));

                return $this->resultFactory->create(ResultFactory::TYPE_REDIRECT)->setPath('*/*/index');
            }
        }

        $page = $this->resultFactory->create(ResultFactory::TYPE_PAGE);
        $page->setActiveMenu('CommerceMigration_DynamicBlocks::manage');
        $page->getConfig()->getTitle()->prepend($row ? (string) $row['name'] : __('New Dynamic Block'));

        return $page;
    }
}
