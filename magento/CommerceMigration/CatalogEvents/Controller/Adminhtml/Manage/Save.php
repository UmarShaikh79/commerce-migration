<?php
/**
 * @package CommerceMigration_CatalogEvents
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CatalogEvents\Controller\Adminhtml\Manage;

use CommerceMigration\CatalogEvents\Exception\EventException;
use CommerceMigration\CatalogEvents\Service\EventImage;
use CommerceMigration\CatalogEvents\Service\EventSaver;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\View\Result\Redirect;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultFactory;

/**
 * Saves an event and its image.
 */
class Save extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Magento_CatalogEvent::events';

    /** @var EventSaver */
    private EventSaver $saver;

    /** @var EventImage */
    private EventImage $images;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param EventSaver $saver
     * @param EventImage $images
     */
    public function __construct(Context $context, EventSaver $saver, EventImage $images)
    {
        parent::__construct($context);
        $this->saver = $saver;
        $this->images = $images;
    }

    /**
     * @inheritDoc
     */
    public function execute(): Redirect
    {
        $request = $this->getRequest();
        $eventId = (int) $request->getParam('event_id');
        /** @var Redirect $redirect */
        $redirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);
        try {
            $display = array_sum(array_map('intval', (array) $request->getParam('display', [])));
            $eventId = $this->saver->save(
                $eventId,
                (int) $request->getParam('category_id'),
                (string) $request->getParam('start'),
                (string) $request->getParam('end'),
                $display,
                (int) $request->getParam('sort_order')
            );
            $storeId = (int) $request->getParam('image_store');
            if ($request->getParam('remove_image')) {
                $this->images->remove($eventId, $storeId);
            }

            if (!empty($request->getFiles('image')['name'])) {
                $this->images->upload('image', $eventId, $storeId);
            }

            $this->messageManager->addSuccessMessage((string) __('You saved the event.'));
        } catch (EventException $exception) {
            $this->messageManager->addErrorMessage($exception->getMessage());

            return $redirect->setPath('eventsadmin/manage/edit', array_filter([
                'event_id' => $eventId,
                'category_id' => (int) $request->getParam('category_id'),
            ]));
        }

        return $redirect->setPath('eventsadmin/manage/index');
    }
}
