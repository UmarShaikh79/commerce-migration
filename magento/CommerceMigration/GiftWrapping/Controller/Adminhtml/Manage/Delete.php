<?php
/**
 * @package CommerceMigration_GiftWrapping
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftWrapping\Controller\Adminhtml\Manage;

use CommerceMigration\GiftWrapping\Service\WrappingEditor;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\View\Result\Redirect;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultFactory;

/**
 * Removes a design.
 */
class Delete extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Magento_GiftWrapping::magento_giftwrapping';

    /** @var WrappingEditor */
    private WrappingEditor $editor;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param WrappingEditor $editor
     */
    public function __construct(Context $context, WrappingEditor $editor)
    {
        parent::__construct($context);
        $this->editor = $editor;
    }

    /**
     * @inheritDoc
     */
    public function execute(): Redirect
    {
        $this->editor->delete((int) $this->getRequest()->getParam('wrapping_id'));
        $this->messageManager->addSuccessMessage((string) __('You deleted the gift wrapping.'));
        /** @var Redirect $redirect */
        $redirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);

        return $redirect->setPath('wrappingadmin/manage/index');
    }
}
