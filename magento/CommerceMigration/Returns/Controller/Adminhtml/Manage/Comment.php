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
 * Writes into the history.
 */
class Comment extends Action implements HttpPostActionInterface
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
            $request = $this->getRequest();
            $this->handling->comment(
                $id,
                (string) $request->getParam('comment'),
                (bool) $request->getParam('visible'),
                (bool) $request->getParam('notify')
            );
            $this->messageManager->addSuccessMessage((string) __('The comment was added.'));
        } catch (LocalizedException $exception) {
            $this->messageManager->addErrorMessage($exception->getMessage());
        }

        /** @var \Magento\Backend\Model\View\Result\Redirect $redirect */
        $redirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);

        return $redirect->setPath('returnsadmin/manage/edit', ['id' => $id]);
    }
}
