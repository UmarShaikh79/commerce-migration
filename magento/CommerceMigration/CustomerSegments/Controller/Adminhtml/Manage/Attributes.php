<?php
/**
 * @package CommerceMigration_CustomerSegments
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CustomerSegments\Controller\Adminhtml\Manage;

use CommerceMigration\CustomerSegments\Model\ResourceModel\AttributeFlags;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Eav\Model\Config;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Psr\Log\LoggerInterface;

/**
 * Saves which attributes segments may use.
 */
class Attributes extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'CommerceMigration_CustomerSegments::manage';

    /** @var AttributeFlags */
    private AttributeFlags $flags;

    /** @var Config */
    private Config $eavConfig;

    /** @var LoggerInterface */
    private LoggerInterface $logger;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param AttributeFlags $flags
     * @param Config $eavConfig
     * @param LoggerInterface $logger
     */
    public function __construct(Context $context, AttributeFlags $flags, Config $eavConfig, LoggerInterface $logger)
    {
        parent::__construct($context);
        $this->flags = $flags;
        $this->eavConfig = $eavConfig;
        $this->logger = $logger;
    }

    /**
     * @inheritdoc
     */
    public function execute()
    {
        try {
            $this->flags->save(array_map('intval', (array) $this->getRequest()->getParam('attributes')));
            $this->eavConfig->clear();
            $this->messageManager->addSuccessMessage(__('The attributes have been saved.'));
        } catch (\Exception $exception) {
            $this->logger->error('Segment attributes not saved.', ['exception' => $exception]);
            $this->messageManager->addErrorMessage(__('The attributes could not be saved. See the log.'));
        }

        return $this->resultFactory->create(ResultFactory::TYPE_REDIRECT)->setPath('*/*/');
    }
}
