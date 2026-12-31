<?php
/**
 * @package CommerceMigration_Invitations
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Invitations\Controller\Adminhtml\Manage;

use CommerceMigration\Invitations\Service\InvitationService;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Exception\LocalizedException;

/**
 * Sends one invitation again.
 */
class Resend extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'CommerceMigration_Invitations::manage';

    private InvitationService $service;

    public function __construct(Context $context, InvitationService $service)
    {
        parent::__construct($context);
        $this->service = $service;
    }

    /**
     * @inheritdoc
     */
    public function execute()
    {
        try {
            $this->service->resend((int) $this->getRequest()->getParam('id'));
            $this->messageManager->addSuccessMessage((string) __('Sent again.'));
        } catch (LocalizedException $exception) {
            $this->messageManager->addErrorMessage($exception->getMessage());
        }

        return $this->resultFactory->create(ResultFactory::TYPE_REDIRECT)->setPath('invitationadmin/manage/index');
    }
}
