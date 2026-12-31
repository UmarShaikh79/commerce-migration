<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Controller\Adminhtml\Account;

use CommerceMigration\GiftCard\Service\DeleteCardService;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;

/**
 * Deletes one gift card account.
 */
class Delete extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'CommerceMigration_GiftCard::save';

    /** @var DeleteCardService */
    private DeleteCardService $deleter;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param DeleteCardService $deleter
     */
    public function __construct(
        Context $context,
        DeleteCardService $deleter
    ) {
        parent::__construct($context);
        $this->deleter = $deleter;
    }

    /**
     * @inheritdoc
     */
    public function execute()
    {
        $this->deleteAccount((int) $this->getRequest()->getParam('id'));

        return $this->resultRedirectFactory->create()->setPath('*/*/');
    }

    /**
     * Deletes one account and says how it went.
     *
     * @param int $accountId
     * @return void
     */
    private function deleteAccount(int $accountId): void
    {
        if ($this->deleter->delete([$accountId]) === 0) {
            $this->messageManager->addErrorMessage(__('The gift card does not exist.'));

            return;
        }

        $this->messageManager->addSuccessMessage(__('You deleted the gift card account.'));
    }
}
