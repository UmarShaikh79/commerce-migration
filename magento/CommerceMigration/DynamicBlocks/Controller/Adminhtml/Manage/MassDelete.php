<?php
/**
 * @package CommerceMigration_DynamicBlocks
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\DynamicBlocks\Controller\Adminhtml\Manage;

use CommerceMigration\DynamicBlocks\Model\ResourceModel\Banners;
use CommerceMigration\DynamicBlocks\Model\ResourceModel\Grid\CollectionFactory;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Ui\Component\MassAction\Filter;

/**
 * Removes the blocks ticked in the list.
 */
class MassDelete extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'CommerceMigration_DynamicBlocks::manage';

    /** @var Filter */
    private Filter $filter;

    /** @var CollectionFactory */
    private CollectionFactory $collections;

    /** @var Banners */
    private Banners $banners;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Filter $filter
     * @param CollectionFactory $collections
     * @param Banners $banners
     */
    public function __construct(
        Context $context,
        Filter $filter,
        CollectionFactory $collections,
        Banners $banners
    ) {
        parent::__construct($context);
        $this->filter = $filter;
        $this->collections = $collections;
        $this->banners = $banners;
    }

    /**
     * @inheritdoc
     */
    public function execute()
    {
        $ids = $this->filter->getCollection($this->collections->create())->getAllIds();
        $this->banners->delete(array_map('intval', $ids));
        $message = (string) __('A total of %1 record(s) have been deleted.', count($ids));
        $this->messageManager->addSuccessMessage($message);

        return $this->resultFactory->create(ResultFactory::TYPE_REDIRECT)->setPath('*/*/index');
    }
}
