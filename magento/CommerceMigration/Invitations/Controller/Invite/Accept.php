<?php
/**
 * @package CommerceMigration_Invitations
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Invitations\Controller\Invite;

use CommerceMigration\Invitations\Model\ResourceModel\Invitations;
use Magento\Customer\Model\Session;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Message\ManagerInterface;

/**
 * The link in the invitation.
 */
class Accept implements HttpGetActionInterface
{
    /** @var \CommerceMigration\Invitations\Model\ResourceModel\Invitations */
    private Invitations $invitations;

    /** @var \Magento\Customer\Model\Session */
    private Session $session;

    /** @var \Magento\Framework\App\RequestInterface */
    private RequestInterface $request;

    /** @var \Magento\Framework\Controller\ResultFactory */
    private ResultFactory $results;

    /** @var \Magento\Framework\Message\ManagerInterface */
    private ManagerInterface $messages;

    /**
     * Constructor.
     *
     * @param Invitations $invitations
     * @param Session $session
     * @param RequestInterface $request
     * @param ResultFactory $results
     * @param ManagerInterface $messages
     */
    public function __construct(
        Invitations $invitations,
        Session $session,
        RequestInterface $request,
        ResultFactory $results,
        ManagerInterface $messages
    ) {
        $this->invitations = $invitations;
        $this->session = $session;
        $this->request = $request;
        $this->results = $results;
        $this->messages = $messages;
    }

    /**
     * @inheritdoc
     */
    public function execute()
    {
        $redirect = $this->results->create(ResultFactory::TYPE_REDIRECT);
        $id = (int) $this->request->getParam('id');
        $code = (string) $this->request->getParam('code');
        if ($this->invitations->findOpen($id, $code) === []) {
            $this->messages->addErrorMessage((string) __('This invitation is no longer valid.'));

            return $redirect->setPath('customer/account/login');
        }

        $this->session->setCommerceInvitation(['id' => $id, 'code' => $code]);

        return $redirect->setPath('customer/account/create');
    }
}
