# Invitations

Module `CommerceMigration_Invitations`, folder `magento/CommerceMigration/Invitations/`. Design page: `docs/areas/31-invitations-reminders.md`.

Customers invite others by email; registration can require an invitation.

**Look here for business logic about:** who may register and who invited them.

## Where to change things

| To change | Go to |
|---|---|
| Sending and accepting | Service/InvitationService.php |

## Admin actions

Invite (with a customer group), send again and cancel: `Controller/Adminhtml/Manage/`. The rules are in
`Service/InvitationService.php`.

## Rules to keep

- A failed email never stops the request.

## Facts from the code

- Tables: `magento_invitation`, `magento_invitation_status_history`, `magento_invitation_track`
- Admin address: `invitationadmin/`
- Storefront address: `invitation/`
- Tests: 2 files in `Test/Unit/`

## Services

Plugin these from your own module.

### `Service/InvitationService.php`
Sends invitations and records who accepted them.
- `invite(CustomerInterface $inviter, string $emails, string $message, int $storeId): int`
- `accept(int $invitationId, string $code, CustomerInterface $customer): void`

### `Service/Mailer.php`
Sends the invitation. A mail that fails never stops the request.
- `send(string $email, string $link, string $message, string $inviter, int $storeId): bool`

## What it hooks into

- `Magento\Customer\Controller\Account\CreatePost` → `Plugin\RequireInvitation` (frontend)
- event `customer_register_success` → `Observer\AcceptOnRegister` (frontend)
