<?php
/**
 * @package CommerceMigration_ScheduledJobs
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\ScheduledJobs\Controller\Adminhtml\Manage;

use CommerceMigration\ScheduledJobs\Service\JobService;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Exception\LocalizedException;

/**
 * Runs a job now.
 */
class Apply extends Action implements HttpPostActionInterface
{
    /** @var \CommerceMigration\ScheduledJobs\Service\JobService */
    private JobService $service;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param JobService $service
     */
    public function __construct(
        Context $context,
        JobService $service
    ) {
        parent::__construct($context);
        $this->service = $service;
    }

    public const ADMIN_RESOURCE = 'CommerceMigration_ScheduledJobs::manage';

    /**
     * @inheritdoc
     */
    public function execute()
    {
        try {
            if (!$this->service->run((int) $this->getRequest()->getParam('id'))) {
                throw new LocalizedException(__('The job failed. The log says why.'));
            }

            $this->messageManager->addSuccessMessage((string) __('Saved.'));
        } catch (LocalizedException $exception) {
            $this->messageManager->addErrorMessage($exception->getMessage());
        }

        return $this->resultFactory->create(ResultFactory::TYPE_REDIRECT)->setPath('jobsadmin/manage/index');
    }
}
