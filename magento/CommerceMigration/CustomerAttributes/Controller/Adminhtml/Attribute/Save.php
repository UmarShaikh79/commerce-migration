<?php
/**
 * @package CommerceMigration_CustomerAttributes
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CustomerAttributes\Controller\Adminhtml\Attribute;

use CommerceMigration\CustomerAttributes\Exception\AttributeException;
use CommerceMigration\CustomerAttributes\Mapper\AttributeInputMapper;
use CommerceMigration\CustomerAttributes\Service\AttributeService;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Psr\Log\LoggerInterface;

/**
 * Saves one attribute.
 */
class Save extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'CommerceMigration_CustomerAttributes::manage';

    /** @var \CommerceMigration\CustomerAttributes\Service\AttributeService */
    private AttributeService $attributes;

    /** @var \CommerceMigration\CustomerAttributes\Mapper\AttributeInputMapper */
    private AttributeInputMapper $mapper;

    /** @var \Psr\Log\LoggerInterface */
    private LoggerInterface $logger;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param AttributeService $attributes
     * @param AttributeInputMapper $mapper
     * @param LoggerInterface $logger
     */
    public function __construct(
        Context $context,
        AttributeService $attributes,
        AttributeInputMapper $mapper,
        LoggerInterface $logger
    ) {
        parent::__construct($context);
        $this->attributes = $attributes;
        $this->mapper = $mapper;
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
            $this->attributes->save($this->mapper->map((array) $this->getRequest()->getParams()));
            $this->messageManager->addSuccessMessage(__('The attribute was saved.'));
        } catch (AttributeException $exception) {
            $this->messageManager->addErrorMessage($exception->getMessage());
        } catch (\Exception $exception) {
            $reason = $exception->getMessage();
            $message = 'Attribute not saved: ' . $reason;
            $context = ['exception' => $exception];
            $this->logger->error($message, $context);
            $this->messageManager->addErrorMessage(__('The attribute could not be saved.'));
        }

        $redirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);

        return $redirect->setPath('customerattributes/attribute/index');
    }
}
