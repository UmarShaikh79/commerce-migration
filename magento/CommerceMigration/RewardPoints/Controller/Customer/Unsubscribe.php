<?php
/**
 * @package CommerceMigration_RewardPoints
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RewardPoints\Controller\Customer;

use CommerceMigration\RewardPoints\Service\NotificationService;
use CommerceMigration\RewardPoints\Service\SubscriptionService;
use Magento\Customer\Model\Session;
use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\RequestInterface;

/**
 * The link in the points emails.
 */
class Unsubscribe extends Action implements HttpGetActionInterface
{
    /** @var \Magento\Customer\Model\Session */
    private Session $customerSession;

    /** @var \CommerceMigration\RewardPoints\Service\SubscriptionService */
    private SubscriptionService $subscriptions;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Session $customerSession
     * @param SubscriptionService $subscriptions
     */
    public function __construct(Context $context, Session $customerSession, SubscriptionService $subscriptions)
    {
        parent::__construct($context);
        $this->customerSession = $customerSession;
        $this->subscriptions = $subscriptions;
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
     * @inheritdoc
     */
    public function execute()
    {
        $customerId = (int) $this->customerSession->getCustomerId();
        $notification = (string) $this->getRequest()->getParam('notification');
        $updates = $this->subscriptions->wants($customerId, NotificationService::UPDATE_ATTRIBUTE);
        $warnings = $this->subscriptions->wants($customerId, NotificationService::WARNING_ATTRIBUTE);
        $this->subscriptions->save(
            $customerId,
            $notification === 'update' ? false : $updates,
            $notification === 'warning' ? false : $warnings
        );
        $this->messageManager->addSuccessMessage(__('You unsubscribed.'));

        return $this->resultRedirectFactory->create()->setPath('reward/account');
    }
}
