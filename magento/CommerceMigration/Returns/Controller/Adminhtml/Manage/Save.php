<?php
/**
 * @package CommerceMigration_Returns
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Returns\Controller\Adminhtml\Manage;

use CommerceMigration\Returns\Service\HandlingService;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\LocalizedException;

/**
 * Takes the statuses and quantities of the lines.
 */
class Save extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Magento_Rma::magento_rma';

    /** @var HandlingService */
    private HandlingService $handling;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param HandlingService $handling
     */
    public function __construct(
        Context $context,
        HandlingService $handling
    ) {
        parent::__construct($context);
        $this->handling = $handling;
    }

    /**
     * @inheritDoc
     */
    public function execute(): ResultInterface
    {
        $id = (int) $this->getRequest()->getParam('id');
        try {
            $this->handling->update($id, (array) $this->getRequest()->getParam('items', []));
            $this->messageManager->addSuccessMessage((string) __('You saved the return.'));
        } catch (LocalizedException $exception) {
            $this->messageManager->addErrorMessage($exception->getMessage());
        }

        /** @var \Magento\Backend\Model\View\Result\Redirect $redirect */
        $redirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);

        return $redirect->setPath('returnsadmin/manage/edit', ['id' => $id]);
    }
}
