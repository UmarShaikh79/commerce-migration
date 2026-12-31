# Admin action log

Module `CommerceMigration_AdminLog`, folder `magento/CommerceMigration/AdminLog/`. Design page: `docs/areas/32-action-log-order-archive.md`.

Records admin changes, with the values before and after, and logins. Shown under System > Action Log, with CSV
and XML export; the same screen chooses what is recorded. Passwords, keys and gift card codes are never stored.

**Look here for business logic about:** which admin actions are recorded; how long the log is kept.

## Where to change things

| To change | Go to |
|---|---|
| What gets recorded | Observer/ and Service/Recorder.php |
| What a change keeps or hides | Service/ChangeFilter.php and Service/ChangeCollector.php |
| The parts that can be switched off | Model/Groups.php |
| Clean up | Cron/ |

## Rules to keep

- Logging must never stop the admin action.

## Facts from the code

- Tables: `magento_logging_event`, `magento_logging_event_changes`
- Admin address: `adminlog/`
- Cron `commerce_admin_log_clean`: `Cron\Clean`
- Tests: 1 files in `Test/Unit/`

## Services

Plugin these from your own module.

### `Service/Recorder.php`
Writes one line of the log. Logging never stops the action.
- `record(string $code, string $action, string $fullAction, bool $success, string $user, ?int $userId, array $info=…): void`
- `clean(): int`

## What it hooks into

- event `controller_action_postdispatch` → `Observer\AdminAction` (adminhtml)
- event `backend_auth_user_login_success` → `Observer\LoginSuccess`
- event `backend_auth_user_login_failed` → `Observer\LoginFailed`
