<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Controller\Adminhtml\Credit;

use CommerceMigration\CompanyCredit\Exception\CreditException;
use CommerceMigration\CompanyCredit\Service\AdjustmentService;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Psr\Log\LoggerInterface;

/**
 * Saves a limit or a received payment.
 */
class Save extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'CommerceMigration_CompanyCredit::manage';

    /** @var \CommerceMigration\CompanyCredit\Service\AdjustmentService */
    private AdjustmentService $adjustments;

    /** @var \Psr\Log\LoggerInterface */
    private LoggerInterface $logger;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param AdjustmentService $adjustments
     * @param LoggerInterface $logger
     */
    public function __construct(
        Context $context,
        AdjustmentService $adjustments,
        LoggerInterface $logger
    ) {
        parent::__construct($context);
        $this->adjustments = $adjustments;
        $this->logger = $logger;
    }

    /**
     * @inheritdoc
     *
     * @return \Magento\Framework\Controller\ResultInterface
     */
    public function execute()
    {
        $request = $this->getRequest();
        $companyId = (int) $request->getParam('company_id');
        try {
            $this->apply($request, $companyId);
            $this->messageManager->addSuccessMessage(__('The company credit was saved.'));
        } catch (CreditException $exception) {
            $this->messageManager->addErrorMessage($exception->getMessage());
        } catch (\Exception $exception) {
            $this->logger->error('Company credit not saved: ' . $exception->getMessage(), ['exception' => $exception]);
            $this->messageManager->addErrorMessage(__('The company credit could not be saved.'));
        }

        $redirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);
        if ($request->getParam('back') === 'company') {
            return $redirect->setPath('commerce_company/company/edit', ['id' => $companyId]);
        }

        return $redirect->setPath('companycredit/credit/index');
    }

    /**
     * Do what the form asks.
     *
     * @param \Magento\Framework\App\RequestInterface $request
     * @param int $companyId
     * @return void
     * @throws CreditException
     */
    private function apply($request, int $companyId): void
    {
        $value = static fn (string $name): string => trim((string) $request->getParam($name));
        $task = $value('task');
        if ($task === 'limit') {
            $exceed = (bool) $request->getParam('exceed_limit');
            $this->adjustments->limit($companyId, $value('credit_limit'), $exceed, $value('comment'));

            return;
        }

        if ($task === 'convert') {
            $from = strtoupper($value('currency_from'));
            $count = $this->adjustments->convert($from, strtoupper($value('currency_to')), $value('rate'));
            $this->messageManager->addNoticeMessage(__('A total of %1 record(s) were updated.', $count));

            return;
        }

        if ($task === 'correct') {
            $this->adjustments->correctReimbursement(
                (int) $value('history_id'),
                $value('reference'),
                $value('comment') === '' ? null : $value('comment')
            );

            return;
        }

        $this->adjustments->reimburse($companyId, $value('amount'), $value('comment'), $value('reference'));
    }
}
