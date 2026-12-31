<?php
/**
 * @package CommerceMigration_OrderArchive
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\OrderArchive\Controller\Adminhtml\Manage;

use CommerceMigration\OrderArchive\Service\ArchiveService;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Exception\LocalizedException;

/**
 * Restores one order.
 */
class Delete extends Action implements HttpPostActionInterface
{
    /** @var \CommerceMigration\OrderArchive\Service\ArchiveService */
    private ArchiveService $service;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param ArchiveService $service
     */
    public function __construct(
        Context $context,
        ArchiveService $service
    ) {
        parent::__construct($context);
        $this->service = $service;
    }

    public const ADMIN_RESOURCE = 'CommerceMigration_OrderArchive::manage';

    /**
     * @inheritdoc
     */
    public function execute()
    {
        try {
            $this->service->restore((int) $this->getRequest()->getParam('order_id'));
            $this->messageManager->addSuccessMessage((string) __('Saved.'));
        } catch (LocalizedException $exception) {
            $this->messageManager->addErrorMessage($exception->getMessage());
        }

        return $this->resultFactory->create(ResultFactory::TYPE_REDIRECT)->setPath('archiveadmin/manage/index');
    }
}
