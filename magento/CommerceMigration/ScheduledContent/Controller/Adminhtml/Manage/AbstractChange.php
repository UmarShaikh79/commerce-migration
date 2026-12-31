<?php
/**
 * @package CommerceMigration_ScheduledContent
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\ScheduledContent\Controller\Adminhtml\Manage;

use Magento\Backend\App\Action;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\LocalizedException;

/**
 * A posted change: does it, says so, and goes back.
 */
abstract class AbstractChange extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'CommerceMigration_ScheduledContent::manage';

    /**
     * Does the work and returns the update to show, or zero for the list.
     *
     * @return int
     * @throws LocalizedException
     */
    abstract protected function change(): int;

    /**
     * @inheritDoc
     */
    public function execute(): ResultInterface
    {
        $updateId = (int) $this->getRequest()->getParam('update_id');
        try {
            $updateId = $this->change();
            $this->messageManager->addSuccessMessage((string) __('Saved.'));
        } catch (LocalizedException $exception) {
            $this->messageManager->addErrorMessage($exception->getMessage());
        }

        $redirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);
        if ($updateId === 0) {
            return $redirect->setPath('scheduleadmin/manage/index');
        }

        $params = ['update_id' => $updateId];
        if ($this->getRequest()->getActionName() === 'save') {
            $params['_query'] = array_filter([
                'type' => (string) $this->getRequest()->getParam('type'),
                'reference' => (string) $this->getRequest()->getParam('reference'),
            ]);
        }

        return $redirect->setPath('scheduleadmin/manage/edit', $params);
    }
}
