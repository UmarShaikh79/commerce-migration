<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Controller;

use Magento\Customer\Model\Session;
use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Exception\LocalizedException;
use Psr\Log\LoggerInterface;

/**
 * Company pages are for signed in customers.
 */
abstract class AbstractAccountAction extends Action
{
    /** @var Session */
    protected Session $customerSession;

    /** @var LoggerInterface */
    protected LoggerInterface $logger;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Session $customerSession
     * @param LoggerInterface $logger
     */
    public function __construct(
        Context $context,
        Session $customerSession,
        LoggerInterface $logger
    ) {
        parent::__construct($context);
        $this->customerSession = $customerSession;
        $this->logger = $logger;
    }

    /**
     * @inheritdoc
     */
    public function dispatch(RequestInterface $request)
    {
        if (!$this->customerSession->authenticate()) {
            $this->_actionFlag->set('', self::FLAG_NO_DISPATCH, true);
        }

        return parent::dispatch($request);
    }

    /**
     * Customer id.
     *
     * @return int
     */
    protected function customerId(): int
    {
        return (int) $this->customerSession->getCustomerId();
    }

    /**
     * Change the abstract account action.
     *
     * @param callable $change Returns the message to show.
     * @param string $path Where to go afterwards.
     * @return \Magento\Framework\Controller\ResultInterface
     */
    protected function change(callable $change, string $path)
    {
        try {
            $this->messageManager->addSuccessMessage((string) $change());
        } catch (LocalizedException $exception) {
            $this->messageManager->addErrorMessage($exception->getMessage());
        } catch (\Exception $exception) {
            $this->logger->error('Company change failed.', ['exception' => $exception]);
            $this->messageManager->addErrorMessage((string) __('It could not be saved.'));
        }

        return $this->resultFactory->create(ResultFactory::TYPE_REDIRECT)->setPath($path);
    }
}
