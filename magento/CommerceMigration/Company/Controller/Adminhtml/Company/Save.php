<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Controller\Adminhtml\Company;

use CommerceMigration\Company\Mapper\CompanyInputMapper;
use CommerceMigration\Company\Service\AdministratorAccount;
use CommerceMigration\Company\Service\MethodSettings;
use CommerceMigration\Company\Service\CompanySaveService;
use CommerceMigration\Company\Ui\DataProvider\CompanyFormDataProvider;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\Request\DataPersistorInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Exception\LocalizedException;
use Psr\Log\LoggerInterface;

/**
 * Saves the form.
 */
class Save extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'CommerceMigration_Company::save';

    /** @var \CommerceMigration\Company\Mapper\CompanyInputMapper */
    private CompanyInputMapper $inputMapper;

    /** @var \CommerceMigration\Company\Service\CompanySaveService */
    private CompanySaveService $saveService;

    /** @var \Magento\Framework\App\Request\DataPersistorInterface */
    private DataPersistorInterface $dataPersistor;

    /** @var \Psr\Log\LoggerInterface */
    private LoggerInterface $logger;

    /** @var AdministratorAccount */
    private AdministratorAccount $administratorAccount;

    /** @var MethodSettings */
    private MethodSettings $methodSettings;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param CompanyInputMapper $inputMapper
     * @param CompanySaveService $saveService
     * @param DataPersistorInterface $dataPersistor
     * @param LoggerInterface $logger
     * @param AdministratorAccount $administratorAccount
     * @param MethodSettings $methodSettings
     */
    public function __construct(
        Context $context,
        CompanyInputMapper $inputMapper,
        CompanySaveService $saveService,
        DataPersistorInterface $dataPersistor,
        LoggerInterface $logger,
        AdministratorAccount $administratorAccount,
        MethodSettings $methodSettings
    ) {
        parent::__construct($context);
        $this->inputMapper = $inputMapper;
        $this->saveService = $saveService;
        $this->dataPersistor = $dataPersistor;
        $this->logger = $logger;
        $this->administratorAccount = $administratorAccount;
        $this->methodSettings = $methodSettings;
    }

    /**
     * Execute.
     *
     * @return \Magento\Framework\Controller\Result\Redirect
     */
    public function execute()
    {
        $post = (array) $this->getRequest()->getPostValue();
        $redirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);
        try {
            $this->administratorAccount->ensure($post);
            $companyId = $this->saveService->save($this->inputMapper->map($post));
            $this->methodSettings->save($companyId, $post);
        } catch (LocalizedException $exception) {
            $this->messageManager->addErrorMessage($exception->getMessage());

            return $this->back($redirect, $post);
        } catch (\Exception $exception) {
            $this->logger->error('Company not saved: ' . $exception->getMessage(), ['exception' => $exception]);
            $this->messageManager->addErrorMessage(__('The company could not be saved.'));

            return $this->back($redirect, $post);
        }

        // The same event Commerce sends, so that a module can save its own part of the form.
        $this->_eventManager->dispatch('adminhtml_company_save_after', [
            'company_id' => $companyId,
            'request' => $this->getRequest(),
        ]);
        $this->messageManager->addSuccessMessage(__('You saved the company.'));
        if ($this->getRequest()->getParam('back')) {
            return $redirect->setPath('*/*/edit', ['id' => $companyId]);
        }

        return $redirect->setPath('*/*/');
    }

    /**
     * Back to the form with what was entered.
     *
     * @param \Magento\Framework\Controller\Result\Redirect $redirect
     * @param array $post
     * @return \Magento\Framework\Controller\Result\Redirect
     */
    private function back($redirect, array $post)
    {
        $this->dataPersistor->set(CompanyFormDataProvider::PERSISTED, $post);
        $companyId = (int) ($post['entity_id'] ?? 0);
        if ($companyId === 0) {
            return $redirect->setPath('*/*/new');
        }

        return $redirect->setPath('*/*/edit', ['id' => $companyId]);
    }
}
