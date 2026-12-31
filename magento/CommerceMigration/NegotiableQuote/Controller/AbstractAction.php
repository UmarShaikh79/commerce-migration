<?php
/**
 * @package CommerceMigration_NegotiableQuote
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\NegotiableQuote\Controller;

use Magento\Customer\Model\Session;
use Magento\Framework\App\ActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Message\ManagerInterface;
use Psr\Log\LoggerInterface;

/**
 * Signed in customers only.
 */
abstract class AbstractAction implements ActionInterface
{
    /** @var \Magento\Customer\Model\Session */
    protected Session $customerSession;

    /** @var \Magento\Framework\App\RequestInterface */
    protected RequestInterface $request;

    /** @var \Magento\Framework\Controller\ResultFactory */
    protected ResultFactory $resultFactory;

    /** @var \Magento\Framework\Message\ManagerInterface */
    protected ManagerInterface $messages;

    /** @var \Psr\Log\LoggerInterface */
    protected LoggerInterface $logger;

    /**
     * Constructor.
     *
     * @param Session $customerSession
     * @param RequestInterface $request
     * @param ResultFactory $resultFactory
     * @param ManagerInterface $messages
     * @param LoggerInterface $logger
     */
    public function __construct(
        Session $customerSession,
        RequestInterface $request,
        ResultFactory $resultFactory,
        ManagerInterface $messages,
        LoggerInterface $logger
    ) {
        $this->customerSession = $customerSession;
        $this->request = $request;
        $this->resultFactory = $resultFactory;
        $this->messages = $messages;
        $this->logger = $logger;
    }

    /**
     * Do the action for the signed in customer.
     *
     * @return ResultInterface
     */
    public function execute()
    {
        if (!$this->customerSession->isLoggedIn()) {
            return $this->redirect('customer/account/login');
        }

        try {
            return $this->act((int) $this->customerSession->getCustomerId());
        } catch (LocalizedException $exception) {
            $this->messages->addErrorMessage($exception->getMessage());
        } catch (\Exception $exception) {
            $this->logger->error('A company action failed.', ['exception' => $exception]);
            $this->messages->addErrorMessage((string) __('Something went wrong.'));
        }

        return $this->redirect('customer/account');
    }

    /**
     * The action itself.
     *
     * @param int $customerId
     * @return ResultInterface
     * @throws LocalizedException
     */
    abstract protected function act(int $customerId): ResultInterface;

    /**
     * Send the customer somewhere.
     *
     * @param string $path
     * @param array<string,mixed> $params
     * @return ResultInterface
     */
    protected function redirect(string $path, array $params = []): ResultInterface
    {
        $redirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);

        return $redirect->setPath($path, $params);
    }
}
