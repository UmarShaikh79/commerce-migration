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
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Psr\Log\LoggerInterface;

/**
 * Deletes a segment.
 */
class Delete extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'CommerceMigration_CustomerSegments::manage';

    /** @var SegmentFactory */
    private SegmentFactory $segmentFactory;

    /** @var SegmentResource */
    private SegmentResource $resource;

    /** @var LoggerInterface */
    private LoggerInterface $logger;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param SegmentFactory $segmentFactory
     * @param SegmentResource $resource
     * @param LoggerInterface $logger
     */
    public function __construct(
        Context $context,
        SegmentFactory $segmentFactory,
        SegmentResource $resource,
        LoggerInterface $logger
    ) {
        parent::__construct($context);
        $this->segmentFactory = $segmentFactory;
        $this->resource = $resource;
        $this->logger = $logger;
    }

    /**
     * @inheritdoc
     */
    public function execute()
    {
        try {
            $segment = $this->segmentFactory->create();
            $this->resource->load($segment, (int) $this->getRequest()->getParam('id'));
            if ($segment->getId()) {
                $this->resource->delete($segment);
                $this->messageManager->addSuccessMessage(__('The segment has been deleted.'));
            }
        } catch (\Exception $exception) {
            $this->logger->error('Segment not deleted.', ['exception' => $exception]);
            $this->messageManager->addErrorMessage(__('The segment could not be deleted. See the log.'));
        }

        return $this->resultFactory->create(ResultFactory::TYPE_REDIRECT)->setPath('*/*/');
    }
}
