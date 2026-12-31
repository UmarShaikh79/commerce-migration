<?php
/**
 * @package CommerceMigration_MultipleWishlist
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\MultipleWishlist\Plugin;

use CommerceMigration\MultipleWishlist\Exception\WishlistException;
use CommerceMigration\MultipleWishlist\Model\Config;
use CommerceMigration\MultipleWishlist\Service\ListService;
use Magento\Customer\Model\Session;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Data\Form\FormKey\Validator;
use Magento\Framework\Message\ManagerInterface;

/**
 * "Add to a new wish list": creates the list first, then lets Open Source add the product to it.
 */
class AddToNewList
{
    private Config $config;

    private Session $customerSession;

    private ListService $lists;

    private RequestInterface $request;

    private Validator $formKeys;

    private RedirectFactory $redirects;

    private ManagerInterface $messages;

    public function __construct(
        Config $config,
        Session $customerSession,
        ListService $lists,
        RequestInterface $request,
        Validator $formKeys,
        RedirectFactory $redirects,
        ManagerInterface $messages
    ) {
        $this->config = $config;
        $this->customerSession = $customerSession;
        $this->lists = $lists;
        $this->request = $request;
        $this->formKeys = $formKeys;
        $this->redirects = $redirects;
        $this->messages = $messages;
    }

    /**
     * @param HttpPostActionInterface|object $subject Wishlist's add, or "move to wish list" from the cart.
     * @param callable $proceed
     * @return mixed
     */
    public function aroundExecute($subject, callable $proceed)
    {
        $name = trim((string) $this->request->getParam('new_wishlist'));
        if ($name === '') {
            return $proceed();
        }

        if (!$this->config->isEnabled()) {
            return $proceed();
        }

        // Without a valid form key Open Source refuses the request itself; nothing is created for it.
        if (!$this->formKeys->validate($this->request)) {
            return $proceed();
        }

        $customerId = (int) $this->customerSession->getCustomerId();
        if ($customerId === 0) {
            return $proceed();
        }

        try {
            $public = (bool) $this->request->getParam('new_wishlist_public');
            $this->request->setParams(['wishlist_id' => $this->lists->create($customerId, $name, $public)]);
        } catch (WishlistException $exception) {
            $this->messages->addErrorMessage($exception->getMessage());

            return $this->redirects->create()->setRefererOrBaseUrl();
        }

        return $proceed();
    }
}
