<?php
/**
 * @package CommerceMigration_Invitations
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Invitations\Observer;

use CommerceMigration\Invitations\Service\InvitationService;
use Magento\Customer\Model\Session;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Marks the invitation accepted when the invited person registers.
 */
class AcceptOnRegister implements ObserverInterface
{
    /** @var \Magento\Customer\Model\Session */
    private Session $session;

    /** @var \CommerceMigration\Invitations\Service\InvitationService */
    private InvitationService $invitations;

    /**
     * Constructor.
     *
     * @param Session $session
     * @param InvitationService $invitations
     */
    public function __construct(
        Session $session,
        InvitationService $invitations
    ) {
        $this->session = $session;
        $this->invitations = $invitations;
    }

    /**
     * React to the event.
     *
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer): void
    {
        $invitation = $this->session->getCommerceInvitation();
        if (!$invitation) {
            return;
        }

        $customer = $observer->getEvent()->getCustomer();
        $this->invitations->accept((int) $invitation['id'], (string) $invitation['code'], $customer);
        $this->session->unsCommerceInvitation();
    }
}
