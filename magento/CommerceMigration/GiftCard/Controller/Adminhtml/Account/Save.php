<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Controller\Adminhtml\Account;

use CommerceMigration\GiftCard\Mapper\AccountInputMapper;
use CommerceMigration\GiftCard\Service\AccountSaveService;
use CommerceMigration\GiftCard\Service\SendCardService;
use CommerceMigration\GiftCard\Ui\DataProvider\AccountFormDataProvider;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\Auth\Session as AdminSession;
use Magento\Framework\App\Request\DataPersistorInterface;
use Magento\Framework\Exception\LocalizedException;
use Psr\Log\LoggerInterface;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultFactory;

/**
 * Saves the form.
 */
class Save extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'CommerceMigration_GiftCard::save';

    /** @var \CommerceMigration\GiftCard\Mapper\AccountInputMapper */
    private AccountInputMapper $inputMapper;

    /** @var \CommerceMigration\GiftCard\Service\AccountSaveService */
    private AccountSaveService $saveService;

    /** @var \Magento\Framework\App\Request\DataPersistorInterface */
    private DataPersistorInterface $dataPersistor;

    /** @var \Magento\Backend\Model\Auth\Session */
    private AdminSession $adminSession;

    /** @var \Psr\Log\LoggerInterface */
    private LoggerInterface $logger;

    /** @var \CommerceMigration\GiftCard\Service\SendCardService */
    private SendCardService $sendService;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param AccountInputMapper $inputMapper
     * @param AccountSaveService $saveService
     * @param DataPersistorInterface $dataPersistor
     * @param AdminSession $adminSession
     * @param LoggerInterface $logger
     * @param SendCardService $sendService
     */
    public function __construct(
        Context $context,
        AccountInputMapper $inputMapper,
        AccountSaveService $saveService,
        DataPersistorInterface $dataPersistor,
        AdminSession $adminSession,
        LoggerInterface $logger,
        SendCardService $sendService
    ) {
        parent::__construct($context);
        $this->inputMapper = $inputMapper;
        $this->saveService = $saveService;
        $this->dataPersistor = $dataPersistor;
        $this->adminSession = $adminSession;
        $this->logger = $logger;
        $this->sendService = $sendService;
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
        $who = (string) __('By admin %1.', $this->adminSession->getUser()->getUserName());
        try {
            $accountId = $this->saveService->save($this->inputMapper->map($post), $who);
        } catch (LocalizedException $exception) {
            $this->messageManager->addErrorMessage($exception->getMessage());

            return $this->back($redirect, $post);
        } catch (\Exception $exception) {
            $this->logger->error('Gift card not saved: ' . $exception->getMessage(), ['exception' => $exception]);
            $this->messageManager->addErrorMessage(__('The gift card could not be saved.'));

            return $this->back($redirect, $post);
        }

        $this->messageManager->addSuccessMessage(__('You saved the gift card account.'));
        $this->send($accountId, $post);
        if ($this->getRequest()->getParam('back')) {
            return $redirect->setPath('*/*/edit', ['id' => $accountId]);
        }

        return $redirect->setPath('*/*/');
    }

    /**
     * Send the save.
     *
     * @param int $accountId
     * @param array $post
     * @return void
     */
    private function send(int $accountId, array $post): void
    {
        $email = trim((string) ($post['recipient_email'] ?? ''));
        if ($email === '') {
            return;
        }

        $name = trim((string) ($post['recipient_name'] ?? ''));
        if (!$this->sendService->send($accountId, $email, $name, (int) ($post['send_store_id'] ?? 0))) {
            $this->messageManager->addWarningMessage(
                __('The code was not emailed. An inactive card is never sent; check the email address.')
            );

            return;
        }

        $this->messageManager->addSuccessMessage(__('The code was emailed.'));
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
        $this->dataPersistor->set(AccountFormDataProvider::PERSISTED, $post);
        $accountId = (int) ($post['giftcardaccount_id'] ?? 0);
        if ($accountId === 0) {
            return $redirect->setPath('*/*/new');
        }

        return $redirect->setPath('*/*/edit', ['id' => $accountId]);
    }
}
