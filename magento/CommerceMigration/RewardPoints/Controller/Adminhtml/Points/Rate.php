<?php
/**
 * @package CommerceMigration_RewardPoints
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RewardPoints\Controller\Adminhtml\Points;

use CommerceMigration\RewardPoints\Exception\BalanceException;
use CommerceMigration\RewardPoints\Service\RateService;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Psr\Log\LoggerInterface;

/**
 * Saves an exchange rate.
 */
class Rate extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'CommerceMigration_RewardPoints::manage';

    /** @var \CommerceMigration\RewardPoints\Service\RateService */
    private RateService $service;

    /** @var \Psr\Log\LoggerInterface */
    private LoggerInterface $logger;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param RateService $service
     * @param LoggerInterface $logger
     */
    public function __construct(Context $context, RateService $service, LoggerInterface $logger)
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
            $this->service->save(
                (int) $request->getParam('website_id'),
                (int) $request->getParam('customer_group_id'),
                (int) $request->getParam('direction'),
                (int) $request->getParam('points'),
                (float) $request->getParam('currency_amount')
            );
            $this->messageManager->addSuccessMessage(__('The rate was saved.'));
        } catch (BalanceException $exception) {
            $this->messageManager->addErrorMessage($exception->getMessage());
        } catch (\Exception $exception) {
            $this->logger->error(
                'The rate could not be saved: ' . $exception->getMessage(),
                ['exception' => $exception]
            );
            $this->messageManager->addErrorMessage(__('The rate could not be saved.'));
        }

        return $this->resultFactory->create(ResultFactory::TYPE_REDIRECT)->setPath('reward/points/index');
    }
}
