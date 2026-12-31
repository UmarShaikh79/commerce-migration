<?php
/**
 * @package CommerceMigration_Returns
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Returns\Controller\Adminhtml\Manage;

use CommerceMigration\Returns\Model\ResourceModel\Returns;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\LocalizedException;

/**
 * Removes a tracking number.
 */
class DelTrack extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Magento_Rma::magento_rma';

    /** @var Returns */
    private Returns $returns;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Returns $returns
     */
    public function __construct(
        Context $context,
        Returns $returns
    ) {
        parent::__construct($context);
        $this->returns = $returns;
    }

    /**
     * @inheritDoc
     */
    public function execute(): ResultInterface
    {
        $id = (int) $this->getRequest()->getParam('id');
        try {
            $this->returns->deleteTrack($id, (int) $this->getRequest()->getParam('track_id'), true);
            $this->messageManager->addSuccessMessage((string) __('The tracking number was removed.'));
        } catch (LocalizedException $exception) {
            $this->messageManager->addErrorMessage($exception->getMessage());
        }

        /** @var \Magento\Backend\Model\View\Result\Redirect $redirect */
        $redirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);

        return $redirect->setPath('returnsadmin/manage/edit', ['id' => $id]);
    }
}
