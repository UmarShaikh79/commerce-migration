<?php
/**
 * @package CommerceMigration_Invitations
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Invitations\Controller\Invite;

use CommerceMigration\Invitations\Service\InvitationService;
use Magento\Customer\Model\Session;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Message\ManagerInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Sends invitations.
 */
class Send implements HttpPostActionInterface
{
    /** @var \Magento\Customer\Model\Session */
    private Session $session;

    /** @var \Magento\Framework\App\RequestInterface */
    private RequestInterface $request;

    /** @var \Magento\Framework\Controller\ResultFactory */
    private ResultFactory $results;

    /** @var \CommerceMigration\Invitations\Service\InvitationService */
    private InvitationService $invitations;

    /** @var \Magento\Framework\Message\ManagerInterface */
    private ManagerInterface $messages;

    /** @var \Magento\Store\Model\StoreManagerInterface */
    private StoreManagerInterface $storeManager;

    /**
     * Constructor.
     *
     * @param Session $session
     * @param RequestInterface $request
     * @param ResultFactory $results
     * @param InvitationService $invitations
     * @param ManagerInterface $messages
     * @param StoreManagerInterface $storeManager
     */
    public function __construct(
        Session $session,
        RequestInterface $request,
        ResultFactory $results,
        InvitationService $invitations,
        ManagerInterface $messages,
        StoreManagerInterface $storeManager
    ) {
        $this->session = $session;
        $this->request = $request;
        $this->results = $results;
        $this->invitations = $invitations;
        $this->messages = $messages;
        $this->storeManager = $storeManager;
    }

    /**
     * @inheritdoc
     */
    public function execute()
    {
        $redirect = $this->results->create(ResultFactory::TYPE_REDIRECT);
        if (!$this->session->isLoggedIn()) {
            return $redirect->setPath('customer/account/login');
        }

        try {
            $count = $this->invitations->invite(
                $this->session->getCustomerData(),
                (string) $this->request->getParam('emails'),
                (string) $this->request->getParam('message'),
                (int) $this->storeManager->getStore()->getId()
            );
            $this->messages->addSuccessMessage((string) __('%1 invitation(s) made.', $count));
        } catch (LocalizedException $exception) {
            $this->messages->addErrorMessage($exception->getMessage());
        }

        return $redirect->setPath('invitation/invite/index');
    }
}
