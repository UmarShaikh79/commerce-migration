<?php
/**
 * @package CommerceMigration_GiftRegistry
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftRegistry\Controller\Adminhtml\Manage;

use CommerceMigration\GiftRegistry\Model\ResourceModel\Registries;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\View\Result\Redirect;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultFactory;

/**
 * Removes a customer's registry.
 */
class Delete extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Magento_GiftRegistry::customer_magento_giftregistry';

    /** @var Registries */
    private Registries $registries;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Registries $registries
     */
    public function __construct(Context $context, Registries $registries)
    {
        parent::__construct($context);
        $this->registries = $registries;
    }

    /**
     * @inheritDoc
     */
    public function execute(): Redirect
    {
        $this->registries->delete((int) $this->getRequest()->getParam('id'));
        $this->messageManager->addSuccessMessage((string) __('You deleted this gift registry.'));
        /** @var Redirect $redirect */
        $redirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);

        return $redirect->setPath('registryadmin/manage/index');
    }
}
