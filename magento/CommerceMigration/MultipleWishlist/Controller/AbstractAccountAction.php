<?php
/**
 * @package CommerceMigration_MultipleWishlist
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\MultipleWishlist\Controller;

use CommerceMigration\MultipleWishlist\Model\Config;
use Magento\Customer\Model\Session;
use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Data\Form\FormKey\Validator;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NotFoundException;
use Magento\Wishlist\Helper\Data as WishlistHelper;
use Psr\Log\LoggerInterface;

/**
 * Base of the wish list changes: a signed in customer, a form key, and only while the feature is on.
 */
abstract class AbstractAccountAction extends Action
{
    protected Session $customerSession;

    private Config $config;

    private Validator $formKeys;

    private WishlistHelper $helper;

    private LoggerInterface $logger;

    public function __construct(
        Context $context,
        Session $customerSession,
        Config $config,
        Validator $formKeys,
        WishlistHelper $helper,
        LoggerInterface $logger
    ) {
        parent::__construct($context);
        $this->customerSession = $customerSession;
        $this->config = $config;
        $this->formKeys = $formKeys;
        $this->helper = $helper;
        $this->logger = $logger;
    }

    /**
     * @inheritdoc
     */
    public function dispatch(RequestInterface $request)
    {
        if (!$this->config->isEnabled()) {
            throw new NotFoundException(__('Page not found.'));
        }

        if (!$this->customerSession->authenticate()) {
            $this->_actionFlag->set('', self::FLAG_NO_DISPATCH, true);
        }

        return parent::dispatch($request);
    }

    protected function customerId(): int
    {
        return (int) $this->customerSession->getCustomerId();
    }

    /**
     * Does a change, shows its message or the reason it failed, and goes to a list.
     *
     * @param callable $change Returns [message, list id to show].
     * @return \Magento\Framework\Controller\ResultInterface
     */
    protected function change(callable $change)
    {
        $redirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);
        if (!$this->formKeys->validate($this->getRequest())) {
            return $redirect->setPath('wishlist');
        }

        try {
            [$message, $wishlistId] = $change();
            $this->messageManager->addSuccessMessage($message);
            $this->helper->calculate();

            return $redirect->setPath('wishlist/index/index', ['wishlist_id' => $wishlistId]);
        } catch (LocalizedException $exception) {
            $this->messageManager->addErrorMessage($exception->getMessage());
        } catch (\Exception $exception) {
            $this->logger->error('Wish list not changed.', ['exception' => $exception]);
            $this->messageManager->addErrorMessage((string) __("The wish list couldn't be changed."));
        }

        return $redirect->setRefererOrBaseUrl();
    }
}
