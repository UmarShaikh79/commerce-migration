<?php
/**
 * @package CommerceMigration_RewardPoints
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RewardPoints\Controller\Adminhtml\Points;

use CommerceMigration\RewardPoints\Exception\BalanceException;
use CommerceMigration\RewardPoints\Service\AdjustmentService;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Psr\Log\LoggerInterface;

/**
 * Saves a change of points an administrator made.
 */
class Save extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'CommerceMigration_RewardPoints::manage';

    /** @var \CommerceMigration\RewardPoints\Service\AdjustmentService */
    private AdjustmentService $service;

    /** @var \Psr\Log\LoggerInterface */
    private LoggerInterface $logger;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param AdjustmentService $service
     * @param LoggerInterface $logger
     */
    public function __construct(Context $context, AdjustmentService $service, LoggerInterface $logger)
    {
        parent::__construct($context);
        $this->service = $service;
        $this->logger = $logger;
    }

    /**
     * @inheritdoc
     */
    public function execute()
    {
        $request = $this->getRequest();
        try {
            $this->service->adjust(
                trim((string) $request->getParam('email')),
                (int) $request->getParam('website_id'),
                trim((string) $request->getParam('points')),
                trim((string) $request->getParam('comment'))
            );
            $this->messageManager->addSuccessMessage(__('The points were changed.'));
        } catch (BalanceException $exception) {
            $this->messageManager->addErrorMessage($exception->getMessage());
        } catch (\Exception $exception) {
            $this->logger->error(
                'The points could not be changed: ' . $exception->getMessage(),
                ['exception' => $exception]
            );
            $this->messageManager->addErrorMessage(__('The points could not be changed.'));
        }

        return $this->resultFactory->create(ResultFactory::TYPE_REDIRECT)->setPath('reward/points/index');
    }
}
