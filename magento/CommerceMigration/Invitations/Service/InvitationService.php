<?php
/**
 * @package CommerceMigration_Invitations
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Invitations\Service;

use CommerceMigration\Invitations\Exception\InvitationException;
use CommerceMigration\Invitations\Model\Config;
use CommerceMigration\Invitations\Model\ResourceModel\Invitations;
use CommerceMigration\Invitations\Service\Mailer;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Framework\Event\ManagerInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Math\Random;
use Magento\Framework\Url;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Framework\Validator\EmailAddress;

/**
 * Sends invitations and records who accepted them.
 */
class InvitationService
{
    /** @var \CommerceMigration\Invitations\Model\Config */
    private Config $config;

    /** @var \CommerceMigration\Invitations\Model\ResourceModel\Invitations */
    private Invitations $invitations;

    /** @var \CommerceMigration\Invitations\Service\Mailer */
    private Mailer $mailer;

    /** @var \Magento\Customer\Api\CustomerRepositoryInterface */
    private CustomerRepositoryInterface $customers;

    /** @var \Magento\Framework\Math\Random */
    private Random $random;

    /** @var \Magento\Framework\UrlInterface */
    private Url $url;

    /** @var \Magento\Framework\Validator\EmailAddress */
    private EmailAddress $validator;

    /** @var ManagerInterface */
    private ManagerInterface $events;

    private StoreManagerInterface $storeManager;

    /**
     * Constructor.
     *
     * @param Config $config
     * @param Invitations $invitations
     * @param Mailer $mailer
     * @param CustomerRepositoryInterface $customers
     * @param Random $random
     * @param Url $url
     * @param EmailAddress $validator
     * @param ManagerInterface $events
     */
    public function __construct(
        Config $config,
        Invitations $invitations,
        Mailer $mailer,
        CustomerRepositoryInterface $customers,
        Random $random,
        Url $url,
        EmailAddress $validator,
        ManagerInterface $events,
        StoreManagerInterface $storeManager
    ) {
        $this->config = $config;
        $this->invitations = $invitations;
        $this->mailer = $mailer;
        $this->customers = $customers;
        $this->random = $random;
        $this->url = $url;
        $this->validator = $validator;
        $this->events = $events;
        $this->storeManager = $storeManager;
    }

    /**
     * Invite the invitation service.
     *
     * @param CustomerInterface $inviter
     * @param string $emails One per line, or separated by commas.
     * @param string $message
     * @param int $storeId
     * @return int How many invitations were made.
     * @throws InvitationException
     */
    public function invite(CustomerInterface $inviter, string $emails, string $message, int $storeId): int
    {
        if (!$this->config->isEnabled()) {
            throw new InvitationException(__('Invitations are not available.'));
        }

        $list = array_unique(array_filter(array_map('trim', preg_split('/[\s,;]+/', $emails) ?: [])));
        if ($list === []) {
            throw new InvitationException(__('Enter 1 to %1 email addresses.', $this->config->maxPerSend()));
        }

        if (count($list) > $this->config->maxPerSend()) {
            throw new InvitationException(__('Enter 1 to %1 email addresses.', $this->config->maxPerSend()));
        }

        foreach ($list as $email) {
            $this->assertMayInvite($email, (int) $inviter->getWebsiteId());
        }

        foreach ($list as $email) {
            $this->send($inviter, $email, trim($message), $storeId);
        }

        return count($list);
    }

    /**
     * Note the account made from an invitation.
     *
     * @param int $invitationId
     * @param string $code
     * @param CustomerInterface $customer
     * @return void
     */
    public function accept(int $invitationId, string $code, CustomerInterface $customer): void
    {
        $invitation = $this->invitations->findOpen($invitationId, $code);
        if ($invitation === []) {
            return;
        }

        $this->invitations->update($invitationId, [
            'status' => 'accepted',
            'referral_id' => (int) $customer->getId(),
            'signup_date' => gmdate('Y-m-d H:i:s'),
        ]);
        $inviterId = (int) $invitation['customer_id'];
        if (!$inviterId) {
            $this->joinGroup($invitation, $customer);

            return;
        }

        $this->invitations->track($inviterId, (int) $customer->getId());
        $this->events->dispatch('commerce_invitation_accepted', ['invitation' => $invitation]);
        if (!$this->config->usesInviterGroup()) {
            return;
        }

        $this->joinGroup($invitation, $customer);
    }

    /**
     * Invites from the admin: no inviter, and the new account joins the chosen group.
     *
     * @param string $emails
     * @param string $message
     * @param int $storeId
     * @param int|null $groupId
     * @return int Invitations made.
     * @throws InvitationException
     */
    public function inviteByAdmin(string $emails, string $message, int $storeId, ?int $groupId): int
    {
        $list = array_unique(array_filter(array_map('trim', preg_split('/[\s,;]+/', $emails) ?: [])));
        if ($list === []) {
            throw new InvitationException(__('Enter at least one email address.'));
        }

        $websiteId = (int) $this->storeManager->getStore($storeId)->getWebsiteId();
        foreach ($list as $email) {
            $this->assertMayInvite($email, $websiteId);
        }

        foreach ($list as $email) {
            $this->create(null, $email, trim($message), $storeId, $groupId, (string) __('The store'));
        }

        return count($list);
    }

    /**
     * Sends an open invitation again, with the same link.
     *
     * @param int $invitationId
     * @return void
     * @throws InvitationException
     */
    public function resend(int $invitationId): void
    {
        $invitation = $this->open($invitationId);
        $storeId = (int) $invitation['store_id'];
        $link = $this->link($invitationId, (string) $invitation['protection_code'], $storeId);
        $message = (string) $invitation['message'];
        $sent = $this->mailer->send((string) $invitation['email'], $link, $message, (string) __('The store'), $storeId);
        if (!$sent) {
            throw new InvitationException(__('The email could not be sent.'));
        }

        $this->invitations->update($invitationId, ['status' => 'sent']);
    }

    /**
     * @param int $invitationId
     * @return void
     * @throws InvitationException
     */
    public function cancel(int $invitationId): void
    {
        $this->open($invitationId);
        $this->invitations->update($invitationId, ['status' => 'canceled']);
    }

    private function joinGroup(array $invitation, CustomerInterface $customer): void
    {
        if ($invitation['group_id'] === null) {
            return;
        }

        $customer->setGroupId((int) $invitation['group_id']);
        $this->customers->save($customer);
    }

    private function open(int $invitationId): array
    {
        $invitation = $this->invitations->find($invitationId);
        if (!in_array($invitation['status'] ?? '', ['new', 'sent'], true)) {
            throw new InvitationException(__('This invitation is no longer open.'));
        }

        return $invitation;
    }

    private function link(int $invitationId, string $code, int $storeId): string
    {
        return $this->url->getUrl(
            'invitation/invite/accept',
            ['id' => $invitationId, 'code' => $code, '_scope' => $storeId, '_nosid' => true]
        );
    }

    /**
     * Assert may invite.
     *
     * @param string $email
     * @param int $websiteId
     * @return void
     * @throws InvitationException
     */
    private function assertMayInvite(string $email, int $websiteId): void
    {
        if (!$this->validator->isValid($email)) {
            throw new InvitationException(__('%1 is not an email address.', $email));
        }

        try {
            $this->customers->get($email, $websiteId);
        } catch (NoSuchEntityException $exception) {
            return;
        }

        throw new InvitationException(__('%1 already has an account.', $email));
    }

    private function send(CustomerInterface $inviter, string $email, string $message, int $storeId): void
    {
        $name = trim($inviter->getFirstname() . ' ' . $inviter->getLastname());
        $this->create((int) $inviter->getId(), $email, $message, $storeId, (int) $inviter->getGroupId(), $name);
    }

    private function create(
        ?int $inviterId,
        string $email,
        string $message,
        int $storeId,
        ?int $groupId,
        string $name
    ): void {
        $code = $this->random->getRandomString(32);
        $id = $this->invitations->insert([
            'customer_id' => $inviterId,
            'email' => $email,
            'protection_code' => $code,
            'store_id' => $storeId,
            'group_id' => $groupId,
            'message' => $message,
            'status' => 'new',
        ]);
        if ($this->mailer->send($email, $this->link($id, $code, $storeId), $message, $name, $storeId)) {
            $this->invitations->update($id, ['status' => 'sent']);
        }
    }
}
