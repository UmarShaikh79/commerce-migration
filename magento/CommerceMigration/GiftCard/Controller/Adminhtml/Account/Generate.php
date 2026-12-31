<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Controller\Adminhtml\Account;

use CommerceMigration\GiftCard\Service\CodePoolService;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Exception\LocalizedException;
use Psr\Log\LoggerInterface;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\ResultFactory;

/**
 * Adds codes to the pool. The admin URL key protects the link.
 */
class Generate extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'CommerceMigration_GiftCard::save';

    /** @var \CommerceMigration\GiftCard\Service\CodePoolService */
    private CodePoolService $codePool;

    /** @var \Psr\Log\LoggerInterface */
    private LoggerInterface $logger;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param CodePoolService $codePool
     * @param LoggerInterface $logger
     */
    public function __construct(Context $context, CodePoolService $codePool, LoggerInterface $logger)
    {
        parent::__construct($context);
        $this->codePool = $codePool;
        $this->logger = $logger;
    }

    /**
     * Execute.
     *
     * @return \Magento\Framework\Controller\Result\Redirect
     */
    public function execute()
    {
        try {
            $this->messageManager->addSuccessMessage(__('%1 codes were generated.', $this->codePool->fill()));
        } catch (LocalizedException $exception) {
            $this->messageManager->addErrorMessage($exception->getMessage());
        } catch (\Exception $exception) {
            $message = 'Gift card codes not generated: ' . $exception->getMessage();
            $this->logger->error($message, ['exception' => $exception]);
            $this->messageManager->addErrorMessage(__('The codes could not be generated.'));
        }

        return $this->resultFactory->create(ResultFactory::TYPE_REDIRECT)
            ->setPath('adminhtml/system_config/edit', ['section' => 'giftcard']);
    }
}
