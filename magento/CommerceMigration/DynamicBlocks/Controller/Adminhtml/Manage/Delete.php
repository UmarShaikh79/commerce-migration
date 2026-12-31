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
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultFactory;

/**
 * Removes one block.
 */
class Delete extends Action implements HttpPostActionInterface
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
        $this->banners->delete([(int) $this->getRequest()->getParam('id')]);
        $this->messageManager->addSuccessMessage((string) __('You deleted the dynamic block.'));

        return $this->resultFactory->create(ResultFactory::TYPE_REDIRECT)->setPath('*/*/index');
    }
}
