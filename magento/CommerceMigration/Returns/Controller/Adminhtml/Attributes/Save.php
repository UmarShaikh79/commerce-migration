<?php
/**
 * @package CommerceMigration_Returns
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Returns\Controller\Adminhtml\Attributes;

use CommerceMigration\Returns\Service\AttributeEditor;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\LocalizedException;

/**
 * Adds and changes fields and their choices.
 */
class Save extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Magento_Rma::rma_attribute';

    /** @var AttributeEditor */
    private AttributeEditor $editor;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param AttributeEditor $editor
     */
    public function __construct(
        Context $context,
        AttributeEditor $editor
    ) {
        parent::__construct($context);
        $this->editor = $editor;
    }

    /**
     * @inheritDoc
     */
    public function execute(): ResultInterface
    {
        try {
            $this->editor->save((array) $this->getRequest()->getParams());
            $this->messageManager->addSuccessMessage((string) __('You saved the attribute.'));
        } catch (LocalizedException $exception) {
            $this->messageManager->addErrorMessage($exception->getMessage());
        }

        /** @var \Magento\Backend\Model\View\Result\Redirect $redirect */
        $redirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);

        return $redirect->setPath('returnsadmin/attributes/index');
    }
}
