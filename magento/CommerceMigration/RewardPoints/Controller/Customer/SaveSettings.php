<?php
/**
 * @package CommerceMigration_RewardPoints
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RewardPoints\Controller\Customer;

use CommerceMigration\RewardPoints\Service\SubscriptionService;
use Magento\Customer\Model\Session;
use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Data\Form\FormKey\Validator;

/**
 * Saves the email choices of the account page.
 */
class SaveSettings extends Action implements HttpPostActionInterface
{
    /** @var \Magento\Customer\Model\Session */
    private Session $customerSession;

    /** @var \CommerceMigration\RewardPoints\Service\SubscriptionService */
    private SubscriptionService $subscriptions;

    /** @var \Magento\Framework\Data\Form\FormKey\Validator */
    private Validator $formKeys;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Session $customerSession
     * @param SubscriptionService $subscriptions
     * @param Validator $formKeys
     */
    public function __construct(
        Context $context,
        Session $customerSession,
        SubscriptionService $subscriptions,
        Validator $formKeys
    ) {
        parent::__construct($context);
        $this->customerSession = $customerSession;
        $this->subscriptions = $subscriptions;
        $this->formKeys = $formKeys;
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
        $redirect = $this->resultRedirectFactory->create()->setPath('reward/account');
        if (!$this->formKeys->validate($this->getRequest())) {
            return $redirect;
        }

        $this->subscriptions->save(
            (int) $this->customerSession->getCustomerId(),
            (bool) $this->getRequest()->getParam('subscribe_updates'),
            (bool) $this->getRequest()->getParam('subscribe_warnings')
        );
        $this->messageManager->addSuccessMessage(__('You saved the settings.'));

        return $redirect;
    }
}
