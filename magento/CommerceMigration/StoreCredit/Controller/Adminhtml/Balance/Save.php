<?php
/**
 * @package CommerceMigration_StoreCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\StoreCredit\Controller\Adminhtml\Balance;

use CommerceMigration\StoreCredit\Exception\BalanceException;
use CommerceMigration\StoreCredit\Service\AdjustmentService;
use CommerceMigration\StoreCredit\Service\BalanceMailer;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Psr\Log\LoggerInterface;

/**
 * Saves a change an administrator made.
 */
class Save extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'CommerceMigration_StoreCredit::manage';

    /** @var \CommerceMigration\StoreCredit\Service\AdjustmentService */
    private AdjustmentService $adjustmentService;

    /** @var \CommerceMigration\StoreCredit\Service\BalanceMailer */
    private BalanceMailer $mailer;

    /** @var \Psr\Log\LoggerInterface */
    private LoggerInterface $logger;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param AdjustmentService $adjustmentService
     * @param BalanceMailer $mailer
     * @param LoggerInterface $logger
     */
    public function __construct(
        Context $context,
        AdjustmentService $adjustmentService,
        BalanceMailer $mailer,
        LoggerInterface $logger
    ) {
        parent::__construct($context);
        $this->adjustmentService = $adjustmentService;
        $this->mailer = $mailer;
        $this->logger = $logger;
    }

    /**
     * @inheritdoc
     */
    public function execute()
    {
        $request = $this->getRequest();
        try {
            $this->adjustmentService->adjust(
                trim((string) $request->getParam('email')),
                (int) $request->getParam('website_id'),
                trim((string) $request->getParam('amount')),
                trim((string) $request->getParam('comment'))
            );
            $this->messageManager->addSuccessMessage(__('The store credit was changed.'));
            $email = trim((string) $request->getParam('email'));
            if ($request->getParam('notify')) {
                if (!$this->mailer->send($email, (int) $request->getParam('website_id'))) {
                    $this->messageManager->addWarningMessage(__('The customer could not be emailed.'));
                }
            }
        } catch (BalanceException $exception) {
            $this->messageManager->addErrorMessage($exception->getMessage());
        } catch (\Exception $exception) {
            $this->logger->error('Store credit not changed: ' . $exception->getMessage(), ['exception' => $exception]);
            $this->messageManager->addErrorMessage(__('The store credit could not be changed.'));
        }

        return $this->resultFactory->create(ResultFactory::TYPE_REDIRECT)->setPath('storecredit/balance/index');
    }
}
