<?php
/**
 * @package CommerceMigration_CustomerSegments
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CustomerSegments\Controller\Adminhtml\Manage;

use CommerceMigration\CustomerSegments\Service\RefreshService;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Psr\Log\LoggerInterface;

/**
 * Refreshes the members of one segment or all.
 */
class Recalculate extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'CommerceMigration_CustomerSegments::manage';

    /** @var RefreshService */
    private RefreshService $refresh;

    /** @var LoggerInterface */
    private LoggerInterface $logger;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param RefreshService $refresh
     * @param LoggerInterface $logger
     */
    public function __construct(
        Context $context,
        RefreshService $refresh,
        LoggerInterface $logger
    ) {
        parent::__construct($context);
        $this->refresh = $refresh;
        $this->logger = $logger;
    }

    /**
     * @inheritdoc
     */
    public function execute()
    {
        $id = (int) $this->getRequest()->getParam('id');
        try {
            $this->messageManager->addSuccessMessage(
                $id ? __('Customers in the segment: %1', $this->refresh->refresh($id))
                    : __('Segments refreshed: %1', $this->refresh->refreshAll())
            );
        } catch (\Exception $exception) {
            $this->logger->error('Segment not refreshed.', ['exception' => $exception]);
            $this->messageManager->addErrorMessage(__('The segment could not be refreshed. See the log.'));
        }

        return $this->resultFactory->create(ResultFactory::TYPE_REDIRECT)
            ->setPath($id ? '*/*/edit' : '*/*/', $id ? ['id' => $id] : []);
    }
}
