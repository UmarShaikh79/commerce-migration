<?php
/**
 * @package CommerceMigration_Invitations
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Invitations\Plugin;

use CommerceMigration\Invitations\Model\Config;
use Magento\Customer\Controller\Account\CreatePost;
use Magento\Customer\Model\Session;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Message\ManagerInterface;

/**
 * Refuses registration without an invitation, when one is required.
 */
class RequireInvitation
{
    /** @var \CommerceMigration\Invitations\Model\Config */
    private Config $config;

    /** @var \Magento\Customer\Model\Session */
    private Session $session;

    /** @var \Magento\Framework\Message\ManagerInterface */
    private ManagerInterface $messages;

    /** @var \Magento\Framework\Controller\Result\RedirectFactory */
    private RedirectFactory $redirects;

    /**
     * Constructor.
     *
     * @param Config $config
     * @param Session $session
     * @param ManagerInterface $messages
     * @param RedirectFactory $redirects
     */
    public function __construct(
        Config $config,
        Session $session,
        ManagerInterface $messages,
        RedirectFactory $redirects
    ) {
        $this->config = $config;
        $this->session = $session;
        $this->messages = $messages;
        $this->redirects = $redirects;
    }

    /**
     * Runs around execute().
     *
     * @param CreatePost $subject
     * @param callable $proceed
     * @return mixed
     */
    public function aroundExecute(CreatePost $subject, callable $proceed)
    {
        if (!$this->config->isRequired()) {
            return $proceed();
        }

        if ($this->session->getCommerceInvitation()) {
            return $proceed();
        }

        $this->messages->addErrorMessage((string) __('You need an invitation to create an account.'));

        return $this->redirects->create()->setPath('customer/account/login');
    }
}
