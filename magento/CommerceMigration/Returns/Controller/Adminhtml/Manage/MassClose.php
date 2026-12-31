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
 * Ends the ticked returns; those already ended are reported and left as they are.
 */
class MassClose extends Action implements HttpPostActionInterface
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
        $closed = 0;
        foreach ((array) $this->getRequest()->getParam('ids', []) as $id) {
            try {
                $this->handling->close((int) $id);
                $closed++;
            } catch (LocalizedException $exception) {
                $this->messageManager->addErrorMessage($exception->getMessage());
            }
        }

        $this->messageManager->addSuccessMessage((string) __('%1 return(s) closed.', $closed));

        /** @var \Magento\Backend\Model\View\Result\Redirect $redirect */
        $redirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);

        return $redirect->setPath('returnsadmin/manage/index');
    }
}
