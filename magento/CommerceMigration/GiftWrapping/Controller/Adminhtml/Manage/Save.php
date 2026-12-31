<?php
/**
 * @package CommerceMigration_GiftWrapping
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftWrapping\Controller\Adminhtml\Manage;

use CommerceMigration\GiftWrapping\Data\Wrapping;
use CommerceMigration\GiftWrapping\Exception\WrappingException;
use CommerceMigration\GiftWrapping\Service\Media;
use CommerceMigration\GiftWrapping\Service\WrappingEditor;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\View\Result\Redirect;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultFactory;

/**
 * Saves a design.
 */
class Save extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Magento_GiftWrapping::magento_giftwrapping';

    /** @var WrappingEditor */
    private WrappingEditor $editor;

    /** @var Media */
    private Media $media;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param WrappingEditor $editor
     * @param Media $media
     */
    public function __construct(Context $context, WrappingEditor $editor, Media $media)
    {
        parent::__construct($context);
        $this->editor = $editor;
        $this->media = $media;
    }

    /**
     * @inheritDoc
     */
    public function execute(): Redirect
    {
        $request = $this->getRequest();
        $wrapping = new Wrapping();
        $wrapping->id = (int) $request->getParam('wrapping_id');
        $wrapping->enabled = (bool) $request->getParam('status');
        $wrapping->price = (float) $request->getParam('price');
        /** @var Redirect $redirect */
        $redirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);
        try {
            if (!empty($request->getFiles('image')['name'])) {
                $wrapping->image = $this->media->upload('image');
            }

            $this->editor->save(
                $wrapping,
                (array) $request->getParam('names', []),
                (array) $request->getParam('websites', [])
            );
            $this->messageManager->addSuccessMessage((string) __('You saved the gift wrapping.'));
        } catch (WrappingException $exception) {
            $this->messageManager->addErrorMessage($exception->getMessage());

            return $redirect->setPath('wrappingadmin/manage/edit', array_filter(['wrapping_id' => $wrapping->id]));
        }

        return $redirect->setPath('wrappingadmin/manage/index');
    }
}
