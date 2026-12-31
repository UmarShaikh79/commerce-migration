<?php
/**
 * @package CommerceMigration_GiftRegistry
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftRegistry\Controller\Adminhtml\Manage;

use CommerceMigration\GiftRegistry\Model\ResourceModel\Types;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\View\Result\Redirect;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultFactory;

/**
 * Changes a type's name, listing and order.
 */
class SaveType extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Magento_GiftRegistry::customer_magento_giftregistry';

    /** @var Types */
    private Types $types;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Types $types
     */
    public function __construct(Context $context, Types $types)
    {
        parent::__construct($context);
        $this->types = $types;
    }

    /**
     * @inheritDoc
     */
    public function execute(): Redirect
    {
        $request = $this->getRequest();
        $label = trim((string) $request->getParam('label'));
        $this->saveType($label);

        /** @var Redirect $redirect */
        $redirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);

        return $redirect->setPath('registryadmin/manage/index');
    }

    /**
     * Saves the type, or says what is missing.
     *
     * @param string $label
     * @return void
     */
    private function saveType(string $label): void
    {
        if ($label === '') {
            $this->messageManager->addErrorMessage((string) __('Enter a label.'));

            return;
        }

        $request = $this->getRequest();
        $this->types->saveInfo(
            (int) $request->getParam('type_id'),
            $label,
            (bool) $request->getParam('is_listed'),
            (int) $request->getParam('sort_order')
        );
        $this->messageManager->addSuccessMessage((string) __('You saved the registry type.'));
    }
}
