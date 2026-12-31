<?php
/**
 * @package CommerceMigration_CustomerAttributes
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CustomerAttributes\Controller\Adminhtml\Attribute;

use CommerceMigration\CustomerAttributes\Exception\AttributeException;
use CommerceMigration\CustomerAttributes\Service\AttributeService;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Psr\Log\LoggerInterface;

/**
 * Removes one attribute and its values.
 */
class Delete extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'CommerceMigration_CustomerAttributes::manage';

    /** @var \CommerceMigration\CustomerAttributes\Service\AttributeService */
    private AttributeService $attributes;

    /** @var \Psr\Log\LoggerInterface */
    private LoggerInterface $logger;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param AttributeService $attributes
     * @param LoggerInterface $logger
     */
    public function __construct(
        Context $context,
        AttributeService $attributes,
        LoggerInterface $logger
    ) {
        parent::__construct($context);
        $this->attributes = $attributes;
        $this->logger = $logger;
    }

    /**
     * @inheritdoc
     *
     * @return \Magento\Framework\Controller\ResultInterface
     */
    public function execute()
    {
        try {
            $this->attributes->delete((int) $this->getRequest()->getParam('attribute_id'));
            $this->messageManager->addSuccessMessage(__('The attribute was removed.'));
        } catch (AttributeException $exception) {
            $this->messageManager->addErrorMessage($exception->getMessage());
        } catch (\Exception $exception) {
            $reason = $exception->getMessage();
            $message = 'Attribute not removed: ' . $reason;
            $context = ['exception' => $exception];
            $this->logger->error($message, $context);
            $this->messageManager->addErrorMessage(__('The attribute could not be removed.'));
        }

        $redirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);

        return $redirect->setPath('customerattributes/attribute/index');
    }
}
