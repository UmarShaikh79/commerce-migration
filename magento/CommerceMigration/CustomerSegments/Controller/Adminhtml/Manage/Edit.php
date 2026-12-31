<?php
/**
 * @package CommerceMigration_CustomerSegments
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CustomerSegments\Controller\Adminhtml\Manage;

use CommerceMigration\CustomerSegments\Model\ResourceModel\Segment as SegmentResource;
use CommerceMigration\CustomerSegments\Model\SegmentFactory;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Registry;

/**
 * One segment with its condition builder.
 */
class Edit extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'CommerceMigration_CustomerSegments::manage';

    /** @var SegmentFactory */
    private SegmentFactory $segmentFactory;

    /** @var SegmentResource */
    private SegmentResource $resource;

    /** @var Registry */
    private Registry $registry;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param SegmentFactory $segmentFactory
     * @param SegmentResource $resource
     * @param Registry $registry
     */
    public function __construct(
        Context $context,
        SegmentFactory $segmentFactory,
        SegmentResource $resource,
        Registry $registry
    ) {
        parent::__construct($context);
        $this->segmentFactory = $segmentFactory;
        $this->resource = $resource;
        $this->registry = $registry;
    }

    /**
     * @inheritdoc
     */
    public function execute()
    {
        $segment = $this->segmentFactory->create();
        $id = (int) $this->getRequest()->getParam('id');
        if ($id) {
            $this->resource->load($segment, $id);
            if (!$segment->getId()) {
                $this->messageManager->addErrorMessage(__('This segment no longer exists.'));

                return $this->resultFactory->create(ResultFactory::TYPE_REDIRECT)->setPath('*/*/');
            }
        }

        $this->registry->register('commerce_segment', $segment);
        $page = $this->resultFactory->create(ResultFactory::TYPE_PAGE);
        $page->setActiveMenu('CommerceMigration_CustomerSegments::manage');
        $page->getConfig()->getTitle()->prepend($segment->getId() ? $segment->getData('name') : __('New Segment'));

        return $page;
    }
}
