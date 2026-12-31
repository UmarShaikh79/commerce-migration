<?php
/**
 * @package CommerceMigration_RequisitionList
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RequisitionList\Controller;

use CommerceMigration\RequisitionList\Model\Config;
use Magento\Customer\Model\Session;
use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NotFoundException;
use Psr\Log\LoggerInterface;

/**
 * Base of the requisition list pages: only for a signed in customer, and only while the feature is on.
 */
abstract class AbstractListAction extends Action
{
    /** @var \Magento\Customer\Model\Session */
    protected Session $customerSession;

    /** @var \CommerceMigration\RequisitionList\Model\Config */
    protected Config $config;

    /** @var \Psr\Log\LoggerInterface */
    protected LoggerInterface $logger;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Session $customerSession
     * @param Config $config
     * @param LoggerInterface $logger
     */
    public function __construct(
        Context $context,
        Session $customerSession,
        Config $config,
        LoggerInterface $logger
    ) {
        parent::__construct($context);
        $this->customerSession = $customerSession;
        $this->config = $config;
        $this->logger = $logger;
    }

    /**
     * @inheritdoc
     */
    public function dispatch(RequestInterface $request)
    {
        if (!$this->config->isListEnabled()) {
            throw new NotFoundException(__('Page not found.'));
        }

        if (!$this->customerSession->authenticate()) {
            $this->_actionFlag->set('', self::FLAG_NO_DISPATCH, true);
        }

        return parent::dispatch($request);
    }

    /**
     * The signed in customer.
     *
     * @return int
     */
    protected function customerId(): int
    {
        return (int) $this->customerSession->getCustomerId();
    }

    /**
     * Do a change, show its message or the reason it failed, and go to a page.
     *
     * @param callable $change Returns the success message.
     * @param string $path Empty to go back.
     * @param array<string,mixed> $params
     * @return \Magento\Framework\Controller\ResultInterface
     */
    protected function change(callable $change, string $path = '', array $params = [])
    {
        try {
            $message = (string) $change();
            if ($message !== '') {
                $this->messageManager->addSuccessMessage($message);
            }
        } catch (LocalizedException $exception) {
            $this->messageManager->addErrorMessage($exception->getMessage());
        } catch (\Exception $exception) {
            $this->logger->error('Requisition list not changed.', ['exception' => $exception]);
            $this->messageManager->addErrorMessage((string) __('The requisition list could not be changed.'));
        }

        $redirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);
        if ($path === '') {
            return $redirect->setRefererOrBaseUrl();
        }

        return $redirect->setPath($path, $params);
    }
}
