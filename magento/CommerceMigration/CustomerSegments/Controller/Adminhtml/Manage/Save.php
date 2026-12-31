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
use CommerceMigration\CustomerSegments\Service\RefreshService;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Exception\LocalizedException;
use Psr\Log\LoggerInterface;

/**
 * Saves a segment and works out its members.
 */
class Save extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'CommerceMigration_CustomerSegments::manage';

    /** @var SegmentFactory */
    private SegmentFactory $segmentFactory;

    /** @var SegmentResource */
    private SegmentResource $resource;

    /** @var RefreshService */
    private RefreshService $refresh;

    /** @var LoggerInterface */
    private LoggerInterface $logger;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param SegmentFactory $segmentFactory
     * @param SegmentResource $resource
     * @param RefreshService $refresh
     * @param LoggerInterface $logger
     */
    public function __construct(
        Context $context,
        SegmentFactory $segmentFactory,
        SegmentResource $resource,
        RefreshService $refresh,
        LoggerInterface $logger
    ) {
        parent::__construct($context);
        $this->segmentFactory = $segmentFactory;
        $this->resource = $resource;
        $this->refresh = $refresh;
        $this->logger = $logger;
    }

    /**
     * @inheritdoc
     */
    public function execute()
    {
        $request = $this->getRequest();
        $redirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);
        $id = (int) $request->getParam('segment_id');
        $name = trim((string) $request->getParam('name'));
        $websites = array_filter(array_map('intval', (array) $request->getParam('website_ids')));
        if ($name === '') {
            $this->messageManager->addErrorMessage(__('Enter a name and choose at least one website.'));

            return $redirect->setPath('*/*/edit', $id ? ['id' => $id] : []);
        }

        if (!$websites) {
            $this->messageManager->addErrorMessage(__('Enter a name and choose at least one website.'));

            return $redirect->setPath('*/*/edit', $id ? ['id' => $id] : []);
        }

        try {
            $segment = $this->segmentFactory->create();
            if ($id) {
                $this->resource->load($segment, $id);
            }

            $segment->addData([
                'name' => $name,
                'description' => (string) $request->getParam('description'),
                'is_active' => (int) $request->getParam('is_active'),
                'website_ids' => $websites,
            ]);
            if (!$segment->getId()) {
                $segment->setData('apply_to', (int) $request->getParam('apply_to'));
            }

            $rule = (array) $request->getPostValue('rule');
            if (!empty($rule['conditions'])) {
                $segment->loadPost(['conditions' => $rule['conditions']]);
            }

            $this->resource->save($segment);
            $this->refresh->refresh((int) $segment->getId());
            $this->messageManager->addSuccessMessage(__('The segment has been saved.'));
            $id = (int) $segment->getId();
        } catch (LocalizedException $exception) {
            $this->messageManager->addErrorMessage($exception->getMessage());
        } catch (\Exception $exception) {
            $this->logger->error('Segment not saved.', ['exception' => $exception]);
            $this->messageManager->addErrorMessage(__('The segment could not be saved. See the log.'));
        }

        return $redirect->setPath('*/*/edit', $id ? ['id' => $id] : []);
    }
}
