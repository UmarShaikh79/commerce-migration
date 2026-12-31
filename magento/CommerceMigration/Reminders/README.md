# Reminder emails

Module `CommerceMigration_Reminders`, folder `magento/CommerceMigration/Reminders/`. Design page: `docs/areas/31-invitations-reminders.md`.

Emails customers about carts or wish lists left for some days.

**Look here for business logic about:** who gets a reminder and when.

## Where to change things

| To change | Go to |
|---|---|
| Who is reminded | Service/ReminderService.php, Model/Condition.php, Model/ConditionMatcher.php |
| When to send again | Model/Schedule.php |
| Coupons | Service/CouponIssuer.php |

## Rules to keep

- A rule with a condition that cannot be run (product attributes, subselections) is listed and not sent at all.
- One email, then again only on the rule's days.

## Facts from the code

- Tables: `magento_reminder_rule`, `magento_reminder_rule_website`, `magento_reminder_rule_coupon`, `magento_reminder_rule_log`, `magento_reminder_template`
- Admin address: `reminderadmin/`
- Cron `commerce_reminders`: `Cron\Send`
- Tests: 1 files in `Test/Unit/`

## Services

Plugin these from your own module.

### `Service/Mailer.php`
Sends one reminder. A mail that fails never stops the others.
- `send(array $customer, string $label, string $description, array $extra=…): bool`

### `Service/ReminderService.php`
Finds who to remind and reminds them once.
- `run(): int`
- `add(array $input): void`
- `delete(int $ruleId): void`
