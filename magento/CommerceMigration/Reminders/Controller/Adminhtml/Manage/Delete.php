<?php
/**
 * @package CommerceMigration_Reminders
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Reminders\Controller\Adminhtml\Manage;

use CommerceMigration\Reminders\Service\ReminderService;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Exception\LocalizedException;

/**
 * Deletes a rule.
 */
class Delete extends Action implements HttpPostActionInterface
{
    /** @var \CommerceMigration\Reminders\Service\ReminderService */
    private ReminderService $service;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param ReminderService $service
     */
    public function __construct(
        Context $context,
        ReminderService $service
    ) {
        parent::__construct($context);
        $this->service = $service;
    }

    public const ADMIN_RESOURCE = 'CommerceMigration_Reminders::manage';

    /**
     * @inheritdoc
     */
    public function execute()
    {
        try {
            $this->service->delete((int) $this->getRequest()->getParam('rule_id'));
            $this->messageManager->addSuccessMessage((string) __('Saved.'));
        } catch (LocalizedException $exception) {
            $this->messageManager->addErrorMessage($exception->getMessage());
        }

        return $this->resultFactory->create(ResultFactory::TYPE_REDIRECT)->setPath('reminderadmin/manage/index');
    }
}
