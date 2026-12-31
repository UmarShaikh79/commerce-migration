<?php
/**
 * @package CommerceMigration_Reminders
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Reminders\Service;

use CommerceMigration\Reminders\Exception\RuleException;
use CommerceMigration\Reminders\Model\Condition;
use CommerceMigration\Reminders\Model\ConditionMatcher;
use CommerceMigration\Reminders\Model\ResourceModel\Rules;
use CommerceMigration\Reminders\Model\Schedule;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Finds who meets a rule's conditions and reminds them, once and then on the rule's days.
 */
class ReminderService
{
    private const PREFIX = 'promo/magento_reminder/';

    private const CHUNK = 500;

    private Rules $rules;

    private Condition $condition;

    private ConditionMatcher $matcher;

    private Schedule $schedule;

    private CouponIssuer $coupons;

    private Mailer $mailer;

    private StoreManagerInterface $storeManager;

    private ScopeConfigInterface $config;

    public function __construct(
        Rules $rules,
        Condition $condition,
        ConditionMatcher $matcher,
        Schedule $schedule,
        CouponIssuer $coupons,
        Mailer $mailer,
        StoreManagerInterface $storeManager,
        ScopeConfigInterface $config
    ) {
        $this->rules = $rules;
        $this->condition = $condition;
        $this->matcher = $matcher;
        $this->schedule = $schedule;
        $this->coupons = $coupons;
        $this->mailer = $mailer;
        $this->storeManager = $storeManager;
        $this->config = $config;
    }

    /**
     * @return int Emails sent.
     */
    public function run(): int
    {
        if ((string) $this->config->getValue(self::PREFIX . 'enabled') === '0') {
            return 0;
        }

        $sent = 0;
        foreach ($this->rules->running(gmdate('Y-m-d')) as $rule) {
            $sent += $this->remind($rule);
        }

        return $sent;
    }

    /**
     * @param array $input The fields of the admin form.
     * @return void
     * @throws RuleException
     */
    public function add(array $input): void
    {
        $text = static fn (string $key): string => trim((string) ($input[$key] ?? ''));
        $kind = $text('kind');
        $days = (int) $text('days');
        $known = in_array($kind, [Condition::CART, Condition::WISHLIST], true);
        if ($text('name') === '' || $text('label') === '' || !$known || $days < 1) {
            throw new RuleException(__('Enter a name, a subject, what to watch and after how many days.'));
        }

        if (preg_match('/^(\d+(\s*,\s*\d+)*)?$/', $text('schedule')) !== 1) {
            throw new RuleException(__('Enter the days to send again as numbers, such as 3,7.'));
        }

        $ids = array_map(static fn ($website) => (int) $website->getId(), $this->storeManager->getWebsites());
        $this->rules->insert([
            'name' => $text('name'),
            'conditions_serialized' => $this->condition->write($kind, $days, $this->leaves($kind, $text)),
            'condition_sql' => '',
            'is_active' => 1,
            'salesrule_id' => (int) $text('salesrule_id') ?: null,
            'schedule' => str_replace(' ', '', $text('schedule')) ?: null,
            'default_label' => $text('label'),
            'default_description' => $text('description'),
        ], array_values($ids));
    }

    public function delete(int $ruleId): void
    {
        $this->rules->delete($ruleId);
    }

    private function leaves(string $kind, callable $text): array
    {
        $leaves = [];
        if ($kind === Condition::WISHLIST) {
            if ($text('shared') !== '') {
                $leaves[] = ['Wishlist\\Sharing', '==', $text('shared'), ''];
            }

            return $leaves;
        }

        if ($text('subtotal') !== '') {
            $leaves[] = ['Cart\\Amount', '>=', (string) (float) $text('subtotal'), 'subtotal'];
        }

        if ($text('qty') !== '') {
            $leaves[] = ['Cart\\Totalquantity', '>=', (string) (float) $text('qty'), ''];
        }

        if ($text('coupon') !== '') {
            $leaves[] = ['Cart\\Couponcode', '==', $text('coupon'), ''];
        }

        if ($text('sku') !== '') {
            $leaves[] = ['Cart\\Sku', '==', $text('sku'), ''];
        }

        return $leaves;
    }

    private function remind(array $rule): int
    {
        $tree = $this->condition->read((string) $rule['conditions_serialized']);
        if ($tree === null) {
            return 0;
        }

        $ruleId = (int) $rule['rule_id'];
        $limit = (int) $this->config->getValue(self::PREFIX . 'limit') ?: 100;
        $sent = 0;
        $after = 0;
        while ($customers = $this->rules->candidates($ruleId, $after, self::CHUNK)) {
            $ids = array_map('intval', array_column($customers, 'customer_id'));
            $after = max($ids);
            $facts = $this->rules->facts($ids);
            $history = $this->rules->history($ruleId, $ids);
            foreach ($customers as $customer) {
                $id = (int) $customer['customer_id'];
                if (!$this->matcher->matches($tree, $facts[$id] ?? [])) {
                    continue;
                }

                if (!$this->isDue($rule, $history[$id] ?? [])) {
                    continue;
                }

                $sent += $this->sendOne($rule, $customer);
                if ($sent >= $limit) {
                    return $sent;
                }
            }
        }

        return $sent;
    }

    private function isDue(array $rule, array $history): bool
    {
        return $this->schedule->isDue(
            $history['first'] ?? null,
            $history['last'] ?? null,
            (string) ($rule['schedule'] ?? ''),
            time()
        );
    }

    /**
     * @return int 1 when the email went.
     */
    private function sendOne(array $rule, array $customer): int
    {
        $ruleId = (int) $rule['rule_id'];
        $customerId = (int) $customer['customer_id'];
        $match = $this->rules->match($ruleId, $customerId);
        $failed = (int) ($match['emails_failed'] ?? 0);
        $threshold = (int) $this->config->getValue(self::PREFIX . 'threshold') ?: 1;
        if ($failed >= $threshold) {
            return 0;
        }

        $coupon = ['id' => null, 'code' => ''];
        if ((int) ($rule['salesrule_id'] ?? 0) > 0) {
            $coupon = $this->coupons->execute((int) $rule['salesrule_id'], (int) ($match['coupon_id'] ?? 0));
        }

        $text = $this->rules->text($ruleId, (int) $customer['store_id']);
        $went = $this->mailer->send(
            $customer,
            (string) (($text['label'] ?? '') ?: $rule['default_label']),
            (string) (($text['description'] ?? '') ?: $rule['default_description']),
            [
                'code' => $coupon['code'],
                'template_id' => $text['template_id'] ?? '',
                'identity' => (string) $this->config->getValue(self::PREFIX . 'identity'),
            ]
        );
        $this->rules->saveMatch($ruleId, $customerId, $coupon['id'], $went ? $failed : $failed + 1);
        if (!$went) {
            return 0;
        }

        $this->rules->log($ruleId, $customerId);

        return 1;
    }
}
