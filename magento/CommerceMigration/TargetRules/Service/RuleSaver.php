<?php
/**
 * @package CommerceMigration_TargetRules
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\TargetRules\Service;

use CommerceMigration\TargetRules\Model\ConditionTypes;
use CommerceMigration\TargetRules\Model\ResourceModel\Rule as RuleResource;
use CommerceMigration\TargetRules\Model\Rule;
use CommerceMigration\TargetRules\Model\RuleFactory;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Stdlib\DateTime\Filter\Date;

/**
 * Checks and stores a rule sent by the admin form.
 */
class RuleSaver
{
    /** @var RuleFactory */
    private RuleFactory $ruleFactory;

    /** @var RuleResource */
    private RuleResource $rules;

    /** @var Date */
    private Date $dateFilter;

    /**
     * Constructor.
     *
     * @param RuleFactory $ruleFactory
     * @param RuleResource $rules
     * @param Date $dateFilter
     */
    public function __construct(RuleFactory $ruleFactory, RuleResource $rules, Date $dateFilter)
    {
        $this->ruleFactory = $ruleFactory;
        $this->rules = $rules;
        $this->dateFilter = $dateFilter;
    }

    /**
     * Store the rule and give its id.
     *
     * @param int $id
     * @param array $data
     * @return int
     * @throws LocalizedException
     */
    public function save(int $id, array $data): int
    {
        $this->check($data);
        $rule = $this->ruleFactory->create();
        if ($id) {
            $this->rules->load($rule, $id);
        }

        if ($id) {
            if (!$rule->getId()) {
                throw new LocalizedException(__('The rule no longer exists.'));
            }
        }

        $trees = (array) ($data['rule'] ?? []);
        $fields = [
            'name' => trim((string) $data['name']),
            'apply_to' => (int) $data['apply_to'],
            'is_active' => (int) ($data['is_active'] ?? 0),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'positions_limit' => (int) ($data['positions_limit'] ?? 0),
            'from_date' => $this->date($data['from_date'] ?? ''),
            'to_date' => $this->date($data['to_date'] ?? ''),
            'customer_segment_ids' => (array) ($data['customer_segment_ids'] ?? []),
        ];
        $this->assertPeriod($fields);

        $rule->loadPost(array_intersect_key($trees, ['conditions' => true, 'actions' => true]));
        $rule->addData($fields);
        // A stored query of the replaced module would no longer match the conditions.
        $rule->addData(['action_select' => null, 'action_select_bind' => null]);
        $this->rules->save($rule);

        return (int) $rule->getId();
    }

    /**
     * Refuse a rule that cannot be stored.
     *
     * @param array $data
     * @return void
     * @throws LocalizedException
     */
    private function check(array $data): void
    {
        $lists = [Rule::RELATED, Rule::UPSELL, Rule::CROSSSELL];
        if (trim((string) ($data['name'] ?? '')) === '') {
            throw new LocalizedException(__('Enter a name and what the rule is for.'));
        }

        if (!in_array((int) ($data['apply_to'] ?? 0), $lists, true)) {
            throw new LocalizedException(__('Enter a name and what the rule is for.'));
        }

        $trees = (array) ($data['rule'] ?? []);
        foreach (['conditions', 'actions'] as $tree) {
            foreach ((array) ($trees[$tree] ?? []) as $condition) {
                $this->checkCondition((array) $condition);
            }
        }
    }

    /**
     * Refuse a condition of an unknown kind or with an impossible attribute name.
     *
     * @param array $condition
     * @return void
     * @throws LocalizedException
     */
    private function checkCondition(array $condition): void
    {
        if (isset($condition['type'])) {
            if (!isset(ConditionTypes::MAP[$condition['type']])) {
                throw new LocalizedException(__('A condition of an unknown kind was sent.'));
            }
        }

        $attribute = (string) ($condition['attribute'] ?? '');
        if ($attribute === '') {
            return;
        }

        if (preg_match('/^[a-z][a-z0-9_]{0,254}$/', $attribute)) {
            return;
        }

        throw new LocalizedException(__('A condition names an invalid attribute.'));
    }

    /**
     * A date as stored, or null.
     *
     * @param mixed $value
     * @return string|null
     * @throws LocalizedException
     */
    private function date($value): ?string
    {
        if ((string) $value === '') {
            return null;
        }

        try {
            return (string) $this->dateFilter->filter((string) $value);
        } catch (\Exception $exception) {
            throw new LocalizedException(__('Enter a valid date.'), $exception);
        }
    }

    /**
     * The end date must not be before the start date.
     *
     * @param array<string,mixed> $fields
     * @return void
     * @throws LocalizedException
     */
    private function assertPeriod(array $fields): void
    {
        if (!$fields['from_date']) {
            return;
        }

        if (!$fields['to_date']) {
            return;
        }

        if ($fields['from_date'] <= $fields['to_date']) {
            return;
        }

        throw new LocalizedException(__('The end date must not be before the start date.'));
    }
}
