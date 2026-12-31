<?php
/**
 * @package CommerceMigration_Returns
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Returns\Controller\Adminhtml\Manage;

use CommerceMigration\Returns\Exception\ReturnException;
use CommerceMigration\Returns\Model\ResourceModel\Returns;
use CommerceMigration\Returns\Service\HandlingService;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\LocalizedException;

/**
 * Adds a tracking number.
 */
class Track extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Magento_Rma::magento_rma';

    /** @var HandlingService */
    private HandlingService $handling;

    /** @var Returns */
    private Returns $returns;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param HandlingService $handling
     * @param Returns $returns
     */
    public function __construct(
        Context $context,
        HandlingService $handling,
        Returns $returns
    ) {
        parent::__construct($context);
        $this->handling = $handling;
        $this->returns = $returns;
    }

    /**
     * @inheritDoc
     */
    public function execute(): ResultInterface
    {
        $id = (int) $this->getRequest()->getParam('id');
        try {
            $rma = $this->returns->find($id);
            if ($rma === null) {
                throw new ReturnException(__('The return does not exist.'));
            }

            $request = $this->getRequest();
            $carrier = (string) $request->getParam('carrier');
            $this->handling->addTrack($rma, $carrier, (string) $request->getParam('number'), true);
            $this->messageManager->addSuccessMessage((string) __('The tracking number was added.'));
        } catch (LocalizedException $exception) {
            $this->messageManager->addErrorMessage($exception->getMessage());
        }

        /** @var \Magento\Backend\Model\View\Result\Redirect $redirect */
        $redirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);

        return $redirect->setPath('returnsadmin/manage/edit', ['id' => $id]);
    }
}
