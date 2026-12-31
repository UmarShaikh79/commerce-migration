<?php
/**
 * @package CommerceMigration_CatalogEvents
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CatalogEvents\Controller\Adminhtml\Manage;

use CommerceMigration\CatalogEvents\Service\EventSaver;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\View\Result\Redirect;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultFactory;

/**
 * Removes an event.
 */
class Delete extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Magento_CatalogEvent::events';

    /** @var EventSaver */
    private EventSaver $saver;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param EventSaver $saver
     */
    public function __construct(Context $context, EventSaver $saver)
    {
        parent::__construct($context);
        $this->saver = $saver;
    }

    /**
     * @inheritDoc
     */
    public function execute(): Redirect
    {
        $this->saver->delete((int) $this->getRequest()->getParam('event_id'));
        $this->messageManager->addSuccessMessage((string) __('You deleted the event.'));
        /** @var Redirect $redirect */
        $redirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);

        return $redirect->setPath('eventsadmin/manage/index');
    }
}
